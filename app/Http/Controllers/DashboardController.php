<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GreenCoffeeLot;
use App\Models\CuppingSession;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use App\Support\OperationalTime;
use App\Support\WorkModule;
use App\Support\AnalyticsAccess;
use App\Support\OperationalReports;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index(Request $request, OperationalReports $reports)
    {
        WorkModule::clear($request);
        $user = $request->user();
        $catalog = $reports->catalog($user);
        $profiles = isset($catalog['stock']) || isset($catalog['roasting'])
            ? $user->mainCompany->sensoryProfiles()->orderBy('name')->pluck('name', 'id')
            : collect();
        $filters = $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'profile_id' => ['nullable', Rule::in($profiles->keys()->all())],
            'range' => 'nullable|in:all',
        ]);
        $today = OperationalTime::now()->startOfDay();
        $all = ($filters['range'] ?? null) === 'all' && !isset($filters['start_date']) && !isset($filters['end_date']);
        $end = isset($filters['end_date']) ? OperationalTime::day($filters['end_date']) : $today;
        $start = isset($filters['start_date']) ? OperationalTime::day($filters['start_date']) : $end->subDays(29);
        if ($end->lessThan($start)) {
            $end = $start;
        }
        $profileId = $filters['profile_id'] ?? null;
        $period = $all ? [] : ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()];
        $presets = [];
        foreach ([
            __('1 dia') => $today,
            __('7 dias') => $today->subDays(6),
            __('30 dias') => $today->subDays(29),
            __('90 dias') => $today->subDays(89),
            __('6 meses') => $today->subMonthsNoOverflow(6)->addDay(),
            __('1 ano') => $today->subYearNoOverflow()->addDay(),
        ] as $label => $date) {
            $presets[$label] = ['start_date' => $date->toDateString(), 'end_date' => $today->toDateString()];
        }
        $presets[__('Geral')] = ['range' => 'all'];
        $profile = $profileId ? ['profile_id' => $profileId] : [];
        $companyId = $user->main_company_id;
        $stock = collect();
        if (isset($catalog['stock'])) {
            $stock = GreenCoffeeLot::without(['attachments', 'locations'])
                ->where('green_coffee_lots.main_company_id', $companyId)
                ->when($profileId, fn ($query) => $query->where('sensory_profile_id', $profileId))
                ->select('sensory_profile_id')->selectRaw('SUM(total_weight) as total_kg')
                ->selectRaw('SUM(CASE WHEN total_weight > 0 THEN quantity_bags ELSE 0 END) as total_sacas')
                ->groupBy('sensory_profile_id')->orderByDesc('total_kg')->get();
        }

        $definitions = [
            'movements' => ['in' => __('Entradas registradas'), 'out' => __('Saídas registradas')],
            'laboratory' => ['sessions' => __('Mesas'), 'cups' => __('Xícaras')],
            'roasting' => ['weight' => __('Peso torrado (kg)')],
        ];
        $charts = [];
        $days = $start->diffInDays($end);
        $periodUnit = match (true) {
            $all => 'month',
            $start->isSameDay($end) => 'hour',
            $days <= 62 => 'day',
            $start->diffInMonths($end) <= 36 => 'month',
            default => 'year',
        };
        $interval = match ($periodUnit) { 'hour' => 'Y-m-d H P', 'day' => 'Y-m-d', 'month' => 'Y-m', 'year' => 'Y' };
        $dateLabel = match ($periodUnit) { 'hour' => __('H:i'), 'day' => __('d/m'), 'month' => 'm/Y', 'year' => 'Y' };
        foreach (array_intersect_key($definitions, $catalog) as $type => $series) {
            $rows = $reports->period($reports->query($type, $companyId), $period['start_date'] ?? null, $period['end_date'] ?? null);
            if ($type !== 'laboratory' && $profileId) {
                $rows->where('sensory_profile_id', $profileId);
            }
            $columns = match ($type) {
                'laboratory' => ['event_at', 'cups'],
                'roasting' => ['event_at', 'weight_out'],
                'movements' => ['event_at', 'status', 'weight'],
            };
            if ($type === 'roasting') {
                $rows->where('status', 'finished');
            } elseif ($type === 'movements') {
                $rows->whereIn('status', ['in', 'out']);
            }
            $totals = array_fill_keys(array_keys($series), 0);
            $byPeriod = [];
            foreach ($rows->select($columns)->cursor() as $row) {
                $key = OperationalTime::local(CarbonImmutable::parse($row->event_at, 'UTC'))->format($interval);
                $values = match ($type) {
                    'laboratory' => ['sessions' => 1, 'cups' => $row->cups],
                    'roasting' => ['weight' => $row->weight_out ?? 0],
                    'movements' => [$row->status => $row->weight],
                };
                foreach ($values as $name => $value) {
                    $byPeriod[$key][$name] = ($byPeriod[$key][$name] ?? 0) + $value;
                    $totals[$name] += $value;
                }
            }
            $labels = [];
            $values = array_fill_keys(array_keys($series), []);
            if ($byPeriod) {
                if ($all) {
                    ksort($byPeriod);
                    $point = OperationalTime::day(array_key_first($byPeriod) . '-01');
                    $chartEnd = OperationalTime::day(array_key_last($byPeriod) . '-01')->addMonth();
                } else {
                    $point = match ($periodUnit) {
                        'month' => $start->startOfMonth(),
                        'year' => $start->startOfYear(),
                        default => $start,
                    };
                    $chartEnd = $end->addDay();
                }
                while ($point < $chartEnd) {
                    $labels[] = $point->format($dateLabel);
                    foreach ($values as $name => &$points) {
                        $points[] = $byPeriod[$point->format($interval)][$name] ?? 0;
                    }
                    unset($points);
                    $point = $periodUnit === 'hour' ? OperationalTime::local($point->utc()->addHour()) : $point->add($periodUnit, 1);
                }
            }
            $charts[$type] = compact('labels', 'series', 'values', 'totals');
        }
        return view('dashboard.index', compact('catalog', 'profiles', 'profileId', 'stock', 'charts', 'period', 'profile', 'presets', 'all'));
    }

    public function selectModule(Request $request, string $module): RedirectResponse
    {
        abort_unless(isset(WorkModule::OPTIONS[$module]), 404);
        abort_unless(WorkModule::isEnabled($request->user()->mainCompany, $module), 403);
        WorkModule::activate($request, $module);

        return redirect()->route('modules.show', $module);
    }

    public function module(Request $request, string $module)
    {
        abort_unless(isset(WorkModule::OPTIONS[$module]), 404);
        $user = $request->user();
        abort_unless(WorkModule::isEnabled($user->mainCompany, $module), 403);
        WorkModule::activate($request, $module);
        if ($module === WorkModule::FARMS && ($user->hasPermission('farm_full') || $user->hasPermission('farm_view'))) {
            $farms = $user->mainCompany->farmUnits()->withCount('plots')->orderBy('name')->get();

            return view('modules.farms.index', compact('farms'));
        }
        if ($module === WorkModule::ROASTING) {
            foreach (['stock' => 'estoque.index', 'roasting' => 'roasting.index'] as $area => $route) {
                if (AnalyticsAccess::allows($user, $area)) {
                    return redirect()->route($route);
                }
            }
        }
        if ($module === WorkModule::LABORATORY && AnalyticsAccess::allows($user, 'laboratory')) {
            return redirect()->route('laboratorio');
        }

        return view('modules.empty', ['module' => WorkModule::OPTIONS[$module]]);
    }

    public function getMovimentacaoData(Request $request) 
    {
        abort_unless(AnalyticsAccess::allows($request->user(), 'stock'), 403);
        $tipo = $request->get('tipo', 'entrada');
        $perfilId = $request->get('perfil_id');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $rangeType = $request->get('range_type');

        $query = ($tipo == 'entrada') ? GreenCoffeeLot::query() : StockMovement::where('type', 'out');

        if ($perfilId) {
            if ($tipo == 'entrada') {
                $query->where('sensory_profile_id', $perfilId);
            } else {
                $query->whereHas('lote', function($q) use ($perfilId) {
                    $q->where('sensory_profile_id', $perfilId);
                });
            }
        }

        $this->filterDays($query, $startDate, $endDate);
        $weightColumn = $tipo === 'entrada' ? 'total_weight' : 'weight';
        $movements = $query->select('created_at', $weightColumn)->orderBy('created_at')->cursor();

        if ($rangeType === 'all') {
            $dados = $movements->map(fn($item) => [
                'peso' => $item->$weightColumn,
                'data' => OperationalTime::local($item->created_at)->format(__('d/m/y') . ' - H:i:s'),
            ])->all();
        } else {
            $days = [];
            foreach ($movements as $item) {
                $day = OperationalTime::local($item->created_at)->toDateString();
                $days[$day] = ($days[$day] ?? 0) + $item->$weightColumn;
            }
            $dados = collect($days)->map(fn($weight, $day) => ['data' => $day, 'peso' => $weight])->values();
        }

        return response()->json([
            'dados' => $dados,
            'titulo' => ($tipo == 'entrada') ? __('RECEBIMENTOS') : __('SAÍDAS (TORRA)'),
            'label' => "kg"
        ]);
    }

    public function getLaboratorioData(Request $request)
    {
        abort_unless(AnalyticsAccess::allows($request->user(), 'laboratory'), 403);
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $rangeType = $request->get('range_type');

        $query = CuppingSession::query();

        $this->filterDays($query, $startDate, $endDate);
        $sessions = $query->select('id', 'created_at')->withCount('items')->orderBy('created_at')->cursor();

        if ($rangeType === 'all') {
            $dados = $sessions->map(fn($s) => [
                'tempo' => OperationalTime::local($s->created_at)->format(__('d/m/y') . ' - H:i:s'),
                'total_mesas' => 1,
                'total_xicaras' => $s->items_count
            ])->all();
        } else {
            $days = [];
            foreach ($sessions as $session) {
                $day = OperationalTime::local($session->created_at)->toDateString();
                $days[$day] ??= ['tempo' => $day, 'total_mesas' => 0, 'total_xicaras' => 0];
                $days[$day]['total_mesas']++;
                $days[$day]['total_xicaras'] += $session->items_count;
            }
            $dados = array_values($days);
        }

        return response()->json(['raw_data' => $dados]);
    }

    private function filterDays($query, ?string $startDate, ?string $endDate): void
    {
        if ($startDate && $endDate) {
            $query->where('created_at', '>=', OperationalTime::day($startDate)->utc())
                ->where('created_at', '<', OperationalTime::day($endDate)->addDay()->utc());
        }
    }

    public function cadastros() { return view('registries.index'); }
    public function laboratorio() { return view('laboratory.index'); }
    public function torrefacao() { return view('roasting.index'); }
}
