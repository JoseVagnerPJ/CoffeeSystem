<?php

namespace App\Http\Controllers;

use App\Models\CuppingSession;
use App\Support\LocalizedNumber;
use App\Support\OperationalReports;
use App\Support\OperationalTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index(Request $request, OperationalReports $reports)
    {
        $user = $request->user();
        $catalog = $reports->catalog($user);
        $type = $request->validate(['type' => 'nullable|string'])['type'] ?? null;
        if (!$type) {
            return view('reports.index', compact('catalog'));
        }
        abort_unless(isset($catalog[$type]), 403);

        $companyId = $user->main_company_id;
        $statuses = $reports->statuses($type);
        $fields = $this->fields($type, $companyId, $statuses);
        $rules = array_map(fn ($field) => $field['rules'], $fields);
        $validated = $request->validate($rules + [
            'output' => 'nullable|in:csv,print',
            'sort' => 'nullable|in:newest,oldest',
            'layout' => 'nullable|in:summary,detail',
        ]);
        $filters = array_filter(Arr::only($validated, array_keys($fields)), fn ($value) => $value !== null && $value !== '');
        $query = $reports->period($reports->query($type, $companyId), $filters['start_date'] ?? null, $filters['end_date'] ?? null);
        foreach ($filters as $name => $value) {
            if ($name === 'status' && $type === 'stock') {
                $query->where('weight', $value === 'available' ? '>' : '<=', 0);
            } elseif (isset($fields[$name]['column'])) {
                $column = $fields[$name]['column'];
                $operator = $fields[$name]['operator'] ?? '=';
                if ($fields[$name]['type'] === 'number') {
                    $query->whereRaw("$column $operator CAST(? AS DECIMAL(14, 2))", [$value]);
                } else {
                    $query->where($column, $operator, $operator === 'like' ? "%$value%" : $value);
                }
            }
        }
        $direction = ($validated['sort'] ?? null) === 'oldest' ? 'asc' : 'desc';
        $query->orderBy('event_at', $direction)->orderBy('id', $direction);
        $columns = $this->columns($type);
        $cell = fn ($row, $key) => $this->cell($row->{$key}, $columns[$key][1] ?? 'text', $statuses);
        $output = $validated['output'] ?? null;
        $detailed = $type === 'laboratory' && ($validated['layout'] ?? null) === 'detail';
        if ($output === 'csv') {
            return response()->streamDownload(function () use ($query, $columns, $cell) {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, array_column($columns, 0), ';', '"', '');
                foreach ($query->lazy(500) as $row) {
                    $values = [];
                    foreach ($columns as $key => $column) {
                        $value = $cell($row, $key);
                        $values[] = !in_array($column[1] ?? 'text', ['number', 'integer', 'percent'], true)
                            && preg_match('/^[\s\x{FEFF}]*[=+@\-\x09\x0d]/u', $value) ? "'" . $value : $value;
                    }
                    fputcsv($file, $values, ';', '"', '');
                }
                fclose($file);
            }, 'q-grader-' . $type . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $filterSummary = [];
        foreach ($filters as $key => $value) {
            $field = $fields[$key];
            $filterSummary[$field['label']] = match ($field['type']) {
                'date' => CarbonImmutable::parse($value)->format(__('d/m/Y')),
                'select' => $field['options'][$value] ?? '#' . $value,
                'number' => LocalizedNumber::format($value, str_contains($field['step'], '.') ? 2 : 0),
                default => $value,
            };
        }
        $parameters = ['type' => $type] + $filters + Arr::only($validated, ['sort']);
        if ($detailed) {
            $parameters['layout'] = 'detail';
        }
        if ($output === 'print') {
            $printRows = $query->lazy(100);
            $sessions = $detailed
                ? $printRows->chunk(100)->flatMap(fn ($chunk) => $this->loadSessions($chunk->pluck('id')->all(), $companyId))
                : null;
            return view('reports.print', compact('catalog', 'type', 'columns', 'cell', 'filterSummary', 'parameters', 'printRows', 'detailed', 'sessions'));
        }

        $rows = $query->paginate(30)->appends($parameters);
        $sessions = $detailed ? $this->loadSessions($rows->pluck('id')->all(), $companyId) : null;
        return view('reports.index', compact('catalog', 'type', 'fields', 'filters', 'columns', 'cell', 'filterSummary', 'parameters', 'rows', 'detailed', 'sessions'));
    }

    private function loadSessions(array $ids, int $companyId)
    {
        $sessions = CuppingSession::where('cupping_sessions.main_company_id', $companyId)
            ->whereIn('id', $ids)
            ->with([
                'profile',
                'items' => fn ($query) => $query->where('cupping_items.main_company_id', $companyId),
                'items.sample',
                'items.evaluations' => fn ($query) => $query->where('cups.main_company_id', $companyId),
            ])
            ->withCount(['evaluations as participants_count' => fn ($query) => $query
                ->where('cups.main_company_id', $companyId)->selectRaw('COUNT(DISTINCT cups.user_id)')])
            ->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $sessions->get($id))->filter()->values();
    }

    private function fields(string $type, int $companyId, array $statuses): array
    {
        $text = fn ($label, $column) => ['label' => $label, 'type' => 'text', 'column' => $column, 'operator' => 'like', 'rules' => 'nullable|string|max:150'];
        $options = fn ($table) => DB::table($table)->where('main_company_id', $companyId)->orderBy('name')->pluck('name', 'id')->all();
        $select = fn ($label, $column, $items) => ['label' => $label, 'type' => 'select', 'column' => $column, 'options' => $items, 'rules' => ['nullable', Rule::in(array_keys($items))]];
        $number = fn ($label, $column, $operator, $step = '0.01') => [
            'label' => $label, 'type' => 'number', 'column' => $column, 'operator' => $operator, 'step' => $step,
            'rules' => 'nullable|' . ($step === '1' ? 'integer' : 'numeric') . '|min:0' . ($column === 'score' ? '|max:100' : '|max:999999999'),
        ];
        $fields = [
            'start_date' => ['label' => $type === 'stock' ? __('Recebido a partir de') : __('Data inicial'), 'type' => 'date', 'rules' => 'nullable|date_format:Y-m-d'],
            'end_date' => ['label' => $type === 'stock' ? __('Recebido até') : __('Data final'), 'type' => 'date', 'rules' => 'nullable|date_format:Y-m-d|after_or_equal:start_date'],
            'reference' => $text($type === 'laboratory' ? __('Nome da Mesa') : __('Referência'), 'reference'),
            'status' => $select($type === 'movements' ? __('Tipo') : __('Status'), 'status', $statuses),
        ];
        if ($type !== 'laboratory') {
            $fields['profile_id'] = $select(__('Perfil Sensorial'), 'sensory_profile_id', $options('sensory_profiles'));
            $fields['min_weight'] = $number(__('Peso mínimo (kg)'), 'weight', '>=');
            $fields['max_weight'] = $number(__('Peso máximo (kg)'), 'weight', '<=');
        }

        return $fields + match ($type) {
            'stock' => [
                'origin' => $text(__('Fornecedor'), 'origin'),
                'process' => $text(__('Processo'), 'process'),
                'min_bags' => $number(__('Mínimo de sacas'), 'bags', '>=', '1'),
            ],
            'movements' => [
                'origin' => $text(__('Fornecedor'), 'origin'),
                'reason' => $text(__('Motivo'), 'reason'),
            ],
            'laboratory' => [
                'protocol' => $select(__('Perfil de Prova (Protocolo)'), 'cupping_profile_id', $options('cupping_profiles')),
                'min_cups' => $number(__('Mínimo de xícaras'), 'cups', '>=', '1'),
                'min_evaluations' => $number(__('Mínimo de avaliações'), 'evaluations', '>=', '1'),
                'min_score' => $number(__('Média de notas mínima'), 'score', '>='),
                'max_score' => $number(__('Média de notas máxima'), 'score', '<='),
            ],
            'roasting' => [
                'machine_id' => $select(__('Torrador'), 'machine_id', $options('machines')),
                'min_output' => $number(__('Peso final mínimo (kg)'), 'weight_out', '>='),
            ],
        };
    }

    private function columns(string $type): array
    {
        return ['event_at' => [$type === 'stock' ? __('Recebimento') : __('Data'), 'date']] + match ($type) {
            'stock' => [
                'reference' => [__('Referência')], 'origin' => [__('Fornecedor')], 'profile' => [__('Perfil Sensorial')],
                'process' => [__('Processo')], 'bags' => [__('Sacas'), 'integer'], 'weight' => [__('Saldo (kg)'), 'number'],
            ],
            'movements' => [
                'reference' => [__('Referência')], 'origin' => [__('Fornecedor')], 'profile' => [__('Perfil Sensorial')],
                'status' => [__('Tipo'), 'status'], 'weight' => [__('Peso (kg)'), 'number'], 'reason' => [__('Motivo')],
            ],
            'laboratory' => [
                'reference' => [__('Nome da Mesa')], 'profile' => [__('Perfil de Prova (Protocolo)')], 'status' => [__('Status'), 'status'],
                'cups' => [__('Xícaras'), 'integer'], 'evaluations' => [__('Avaliações'), 'integer'],
            ],
            'roasting' => [
                'reference' => [__('Referência')], 'batch_number' => [__('Ciclo'), 'integer'], 'machine' => [__('Torrador')],
                'profile' => [__('Perfil Sensorial')], 'status' => [__('Status'), 'status'], 'weight' => [__('Peso inicial (kg)'), 'number'],
                'weight_out' => [__('Peso final (kg)'), 'number'], 'yield_pct' => [__('Rendimento'), 'percent'],
            ],
        };
    }

    private function cell($value, string $format, array $statuses): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($format) {
            'date' => OperationalTime::local(CarbonImmutable::parse($value, 'UTC'))->format(__('d/m/Y H:i')),
            'status' => $statuses[$value] ?? $value,
            'number' => LocalizedNumber::format($value, 2),
            'integer' => LocalizedNumber::format($value, 0),
            'percent' => LocalizedNumber::format($value, 1) . '%',
            default => (string) $value,
        };
    }
}
