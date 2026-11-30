<?php

namespace App\Http\Controllers;

use App\Models\GreenCoffeeLot;
use App\Models\Machine;
use App\Models\RoastDemand;
use App\Models\RoastingBatch;
use App\Models\SensoryProfile;
use App\Models\User;
use App\Support\LocalizedNumber;
use App\Support\OperationalTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RoastController extends Controller
{
    public function index(Request $request)
    {
        $machines = $this->company(Machine::class)->where('is_active', true)
            ->withMax('cleaningLogs', 'cleaned_at')->withCasts(['cleaning_logs_max_cleaned_at' => 'datetime'])
            ->orderBy('id')->get();
        $demandsByMachine = $this->company(RoastDemand::class)
            ->whereIn('machine_id', $machines->modelKeys())
            ->with([
                'lot' => fn ($query) => $query->without(['attachments', 'locations', 'sensoryProfile'])->select(['id', 'reference']),
                'machine', 'mestre', 'batches', 'sensoryProfile',
            ])
            ->orderBy('position')->orderBy('id')->get()->groupBy('machine_id');
        $selectedMachine = $machines->firstWhere('id', (int) $request->query('machine_id')) ?? $machines->first();
        $canOperate = $request->user()->hasPermission('roast_full');

        return view('roasting.index', compact('machines', 'demandsByMachine', 'selectedMachine', 'canOperate'));
    }

    public function getStats(Request $request)
    {
        $now = OperationalTime::now();
        $period = $request->input('period', 'S');
        $hourly = $period === 'D';
        $points = $hourly ? 24 : ($period === 'M' ? 30 : 7);
        $anchor = $hourly ? $now->startOfHour() : $now->startOfDay();
        $start = $hourly ? $anchor->utc()->subHours($points - 1) : $anchor->subDays($points - 1);
        $today = $now->toDateString();
        $machineId = (int) $request->machine_id;
        $companyId = $request->user()->main_company_id;

        $batches = DB::table('roasting_batches as batches')
            ->join('roast_demands as demands', 'demands.id', '=', 'batches.roast_demand_id')
            ->where('batches.main_company_id', $companyId)
            ->where('demands.main_company_id', $companyId)
            ->where('batches.status', 'finished')
            ->whereBetween('batches.finished_at', [$start->utc(), $now->utc()])
            ->select('batches.weight_in', 'batches.finished_at', 'demands.machine_id')
            ->cursor();

        $totals = [];
        $todayGlobal = $todayMachine = 0;
        foreach ($batches as $batch) {
            $date = OperationalTime::local(CarbonImmutable::parse($batch->finished_at, 'UTC'));
            $key = $hourly ? $date->startOfHour()->utc()->toDateTimeString() : $date->toDateString();
            $totals[$key] ??= ['global' => 0, 'machine' => 0];
            $totals[$key]['global'] += $batch->weight_in;
            $selectedMachine = (int) $batch->machine_id === $machineId;
            if ($selectedMachine) {
                $totals[$key]['machine'] += $batch->weight_in;
            }
            if ($date->toDateString() === $today) {
                $todayGlobal += $batch->weight_in;
                $todayMachine += $selectedMachine ? $batch->weight_in : 0;
            }
        }

        $chart = ['labels' => [], 'global' => [], 'machine' => []];
        for ($index = 0; $index < $points; $index++) {
            $date = $hourly ? $start->addHours($index) : $start->addDays($index);
            $key = $hourly ? $date->utc()->toDateTimeString() : $date->toDateString();
            $chart['labels'][] = OperationalTime::local($date)->format($hourly ? 'H:00' : __('d/m'));
            $chart['global'][] = $totals[$key]['global'] ?? 0;
            $chart['machine'][] = $totals[$key]['machine'] ?? 0;
        }

        return response()->json([
            'global_weight' => LocalizedNumber::format($todayGlobal, 2),
            'machine_weight' => LocalizedNumber::format($todayMachine, 2),
            'chart' => $chart,
        ]);
    }

    public function searchLots(Request $request)
    {
        return $this->company(GreenCoffeeLot::class)->without(['attachments', 'sensoryProfile', 'locations'])
            ->where('reference', 'like', "%{$request->q}%")->where('total_weight', '>', 0)
            ->limit(30)->get(['id', 'reference', 'total_weight', 'origin']);
    }

    public function searchProfiles(Request $request)
    {
        return $this->company(SensoryProfile::class)->where('name', 'like', "%{$request->q}%")
            ->limit(30)->get(['id', 'name', 'color_hex']);
    }

    public function searchMestres(Request $request)
    {
        return $this->company(User::class)->where('is_active', true)->where('name', 'like', "%{$request->q}%")
            ->limit(30)->get(['id', 'name']);
    }

    public function getLotInfo($id)
    {
        return $this->company(GreenCoffeeLot::class)->findOrFail($id);
    }

    public function store(Request $request)
    {
        $data = $request->validateWithBag('roastDemand', [
            'green_coffee_lot_id' => ['required', 'integer'],
            'sensory_profile_id' => ['required', 'integer'],
            'machine_id' => ['required', 'integer'],
            'mestre_user_id' => ['required', 'integer'],
            'total_weight' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'partial_weight' => ['required', 'numeric', 'min:0.01', 'max:999999.99', 'lte:total_weight'],
            'roast_level' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $machine = $this->company(Machine::class)->where('is_active', true)->lockForUpdate()->findOrFail($data['machine_id']);
            $lot = $this->company(GreenCoffeeLot::class)->without(['attachments', 'sensoryProfile', 'locations'])
                ->lockForUpdate()->findOrFail($data['green_coffee_lot_id']);
            $this->company(SensoryProfile::class)->findOrFail($data['sensory_profile_id']);
            $this->company(User::class)->where('is_active', true)->findOrFail($data['mestre_user_id']);

            $total = (int) round($data['total_weight'] * 100);
            $partial = (int) round($data['partial_weight'] * 100);
            $remainder = $total % $partial;
            $cycleCount = intdiv($total, $partial);
            $min = (int) round($machine->min_capacity * 100);
            $max = (int) round($machine->max_capacity * 100);

            if ($partial < $min || $partial > $max || ($remainder > 0 && ($remainder < $min || $remainder > $max))) {
                throw ValidationException::withMessages(['partial_weight' => __('Os ciclos precisam respeitar a capacidade do torrador.')])->errorBag('roastDemand');
            }
            if ($total > (int) round($lot->total_weight * 100)) {
                throw ValidationException::withMessages(['total_weight' => __('O peso solicitado excede o saldo do lote.')])->errorBag('roastDemand');
            }

            $demand = $this->company(RoastDemand::class)->create(array_merge($data, [
                'main_company_id' => $lot->main_company_id,
                'user_id' => $request->user()->id,
                'reference' => 'TR-' . Str::uuid(),
                'total_weight_requested' => $total / 100,
                'partial_weight' => $partial / 100,
                'status' => 'pending',
                'position' => $this->company(RoastDemand::class)->where('machine_id', $machine->id)
                    ->where('status', 'pending')->max('position') + 1,
            ]));

            for ($cycle = 1; $cycle <= $cycleCount + ($remainder > 0); $cycle++) {
                $demand->batches()->create([
                    'main_company_id' => $lot->main_company_id,
                    'batch_number' => $cycle,
                    'weight_in' => ($cycle <= $cycleCount ? $partial : $remainder) / 100,
                    'mestre_user_id' => $demand->mestre_user_id,
                    'status' => 'pending',
                ]);
            }

            $lot->decrement('total_weight', $demand->total_weight_requested);
            $lot->movements()->create([
                'main_company_id' => $lot->main_company_id,
                'user_id' => $request->user()->id,
                'type' => 'out',
                'weight' => $demand->total_weight_requested,
                'reason' => "Torra {$demand->reference}",
            ]);
        });

        return redirect()->route('roasting.index', ['machine_id' => $data['machine_id']])
            ->with('success', __('Demanda enviada para o final da fila!'));
    }

    public function updateOrder(Request $request)
    {
        $data = $request->validate([
            'machine_id' => ['required', 'integer'],
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer', 'distinct'],
        ]);

        DB::transaction(function () use ($data) {
            $machine = $this->company(Machine::class)->lockForUpdate()->findOrFail($data['machine_id']);
            $queued = $this->company(RoastDemand::class)->where('machine_id', $machine->id)
                ->where('status', 'pending')->lockForUpdate()->get()->keyBy('id');
            abort_unless($queued->count() === count($data['order']), 409, __('A fila foi alterada. Atualize a página.'));
            foreach (array_values($data['order']) as $index => $item) {
                $demand = $queued->get($item['id']);
                abort_unless($demand, 409, __('A fila foi alterada. Atualize a página.'));
                $demand->update(['position' => $index + 1]);
            }
        });

        return response()->json(['success' => true]);
    }

    public function apiQueue()
    {
        return response()->json([
            'mestre_name' => auth()->user()->name,
            'machines' => $this->company(Machine::class)->where('is_active', true)->get(),
            'demands' => $this->company(RoastDemand::class)->with(['lot.locations', 'sensoryProfile', 'batches', 'machine'])
                ->where('mestre_user_id', auth()->id())->orderBy('position')->get(),
        ]);
    }

    public function apiStartBatch($id)
    {
        return $this->withBatch($id, function ($batch, $demand, $machine) {
            if ($batch->status !== 'roasting') {
                abort_unless($batch->status === 'pending' && $machine->is_active, 409, __('Este ciclo não pode ser iniciado.'));
                $running = $this->company(RoastingBatch::class)->where('status', 'roasting')
                    ->whereHas('demand', fn ($query) => $query->where('machine_id', $machine->id))
                    ->lockForUpdate()->first(['id']);
                abort_if($running, 409, __('Já existe um ciclo em andamento neste torrador.'));

                $batch->update(['status' => 'roasting', 'started_at' => now()]);
                $demand->update(['status' => 'roasting']);
            }

            return response()->json(['success' => true, 'started_at' => $batch->started_at?->timestamp]);
        });
    }

    public function apiFinishBatch(Request $request, $id)
    {
        if (is_string($request->weight_out)) {
            $request->merge(['weight_out' => str_replace(',', '.', $request->weight_out)]);
        }
        $data = $request->validate([
            'weight_out' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'start_time' => ['nullable', 'string', 'max:50'],
        ]);

        return $this->withBatch($id, function ($batch, $demand, $machine) use ($request, $data) {
            if ($batch->status === 'finished') {
                return response()->json(['success' => true]);
            }
            abort_unless($batch->status === 'roasting', 409, __('Inicie o ciclo antes de finalizá-lo.'));
            if ($data['weight_out'] > $batch->weight_in) {
                throw ValidationException::withMessages(['weight_out' => __('O peso final deve ser menor ou igual à carga inicial.')]);
            }

            $now = now();
            $start = $batch->started_at;
            if (!empty($data['start_time'])) {
                try {
                    $start = CarbonImmutable::parse($data['start_time'], OperationalTime::zone())->utc();
                } catch (\Exception $exception) {
                    throw ValidationException::withMessages(['start_time' => __('Informe um horário de início válido.')]);
                }
            }
            if (!$start || $start->greaterThan($now)) {
                throw ValidationException::withMessages(['start_time' => __('Informe um horário de início válido.')]);
            }

            $batch->update([
                'status' => 'finished',
                'weight_out' => $data['weight_out'],
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $batch->notes,
                'is_special_tour' => $request->boolean('is_special', $batch->is_special_tour),
                'started_at' => $start,
                'finished_at' => $now,
            ]);
            $machine->increment('current_roasts');
            $this->finishDemandIfComplete($demand);

            return response()->json(['success' => true]);
        });
    }

    public function apiUpdateBatch(Request $request, $id)
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:4000']]);
        return $this->withBatch($id, function ($batch) use ($request, $data) {
            $batch->update([
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $batch->notes,
                'is_special_tour' => $request->boolean('is_special', $batch->is_special_tour),
            ]);

            return response()->json(['success' => true]);
        });
    }

    public function apiDiscardBatch(Request $request, $id)
    {
        $data = $request->validate(['justification' => ['nullable', 'string', 'max:4000']]);
        return $this->withBatch($id, function ($batch, $demand) use ($data) {
            if ($batch->status !== 'discarded') {
                abort_unless(in_array($batch->status, ['pending', 'roasting'], true), 409, __('Este ciclo não pode ser descartado.'));
                $batch->update([
                    'status' => 'discarded',
                    'finished_at' => now(),
                    'justification' => $data['justification'] ?? null,
                ]);
                $this->finishDemandIfComplete($demand);
            }

            return response()->json(['success' => true, 'message' => __('Ciclo descartado.')]);
        });
    }

    public function apiConfirmSplit(Request $request, $id)
    {
        $data = $request->validate(['num_remaining' => ['required', 'integer', 'min:0']]);
        $original = $this->company(RoastDemand::class)->findOrFail($id);

        return DB::transaction(function () use ($original, $data) {
            $machine = $this->company(Machine::class)->lockForUpdate()->findOrFail($original->machine_id);
            $demand = $this->company(RoastDemand::class)->lockForUpdate()->findOrFail($original->id);
            $batches = $demand->batches()->orderBy('batch_number')->lockForUpdate()->get();
            $pending = $batches->where('status', 'pending')->values();
            $keep = (int) $data['num_remaining'];

            if ($keep >= $pending->count() || ($keep === 0 && $pending->count() === $batches->count())) {
                throw ValidationException::withMessages(['num_remaining' => __('Mantenha pelo menos um ciclo na demanda original e mova ao menos um ciclo pendente.')]);
            }

            $moved = $pending->slice($keep)->values();
            $weight = $moved->sum('weight_in');
            $position = $demand->position + 1;
            $this->company(RoastDemand::class)->where('machine_id', $machine->id)->where('status', 'pending')
                ->where('position', '>=', $position)->increment('position');

            $newDemand = $demand->replicate();
            $newDemand->fill([
                'reference' => Str::limit($demand->reference, 200, '') . '-P-' . Str::uuid(),
                'total_weight_requested' => $weight,
                'status' => 'pending',
                'position' => $position,
            ])->save();

            foreach ($moved as $index => $batch) {
                $batch->update(['roast_demand_id' => $newDemand->id, 'batch_number' => $index + 1]);
            }
            $demand->decrement('total_weight_requested', $weight);
            if ($demand->status === 'awaiting_split_confirmation') {
                $demand->update(['status' => $batches->contains('status', 'roasting') ? 'roasting' : 'pending']);
            }
            $this->finishDemandIfComplete($demand);

            return response()->json(['success' => true, 'message' => __('Demanda reorganizada com sucesso.')]);
        });
    }

    public function apiRegisterCleaning(Request $request, $id)
    {
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:4000']]);

        return DB::transaction(function () use ($request, $id, $data) {
            $machine = $this->company(Machine::class)->lockForUpdate()->findOrFail($id);
            $machine->cleaningLogs()->create([
                'main_company_id' => $machine->main_company_id,
                'user_id' => $request->user()->id,
                'cleaned_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);
            $machine->update(['current_roasts' => 0]);

            return response()->json(['success' => true, 'current_roasts' => 0, 'message' => __('Limpeza registrada.')]);
        });
    }

    private function withBatch($id, callable $action)
    {
        $batch = $this->company(RoastingBatch::class)->findOrFail($id);
        $demand = $this->company(RoastDemand::class)->findOrFail($batch->roast_demand_id);

        return DB::transaction(function () use ($id, $demand, $action) {
            $machine = $this->company(Machine::class)->lockForUpdate()->findOrFail($demand->machine_id);
            $demand = $this->company(RoastDemand::class)->lockForUpdate()->findOrFail($demand->id);
            $batch = $demand->batches()->where('main_company_id', $demand->main_company_id)->lockForUpdate()->findOrFail($id);

            return $action($batch, $demand, $machine);
        });
    }

    private function finishDemandIfComplete(RoastDemand $demand): void
    {
        $open = $demand->batches()->whereIn('status', ['pending', 'roasting'])->lockForUpdate()->first(['id']);
        if (!$open) {
            $demand->update(['status' => 'finished']);
        }
    }

    private function company(string $model)
    {
        return $model::where('main_company_id', auth()->user()->main_company_id);
    }
}
