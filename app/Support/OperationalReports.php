<?php

namespace App\Support;

use App\Models\User;
use App\Models\Cup;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class OperationalReports
{
    public function catalog(User $user): array
    {
        return array_filter([
            'stock' => [__('Estoque verde'), __('Saldo dos lotes por fornecedor e perfil sensorial.'), 'bi-box-seam'],
            'movements' => [__('Movimentações de estoque'), __('Entradas, saídas e ajustes registrados no estoque.'), 'bi-arrow-left-right'],
            'laboratory' => [__('Mesas de prova'), __('Protocolos, xícaras, avaliações e médias de notas.'), 'bi-clipboard-pulse'],
            'roasting' => [__('Ciclos de torra'), __('Acompanhe pesos, rendimento e situação por torrador.'), 'bi-fire'],
        ], fn ($report, $key) => AnalyticsAccess::allows($user, $key), ARRAY_FILTER_USE_BOTH);
    }

    public function query(string $type, int $companyId): Builder
    {
        $query = match ($type) {
            'stock' => DB::table('green_coffee_lots as lots')
                ->leftJoin('sensory_profiles as p', fn ($join) => $join->on('p.id', '=', 'lots.sensory_profile_id')->on('p.main_company_id', '=', 'lots.main_company_id'))
                ->where('lots.main_company_id', $companyId)
                ->selectRaw('lots.id, lots.created_at as event_at, lots.reference, lots.origin, lots.process, lots.sensory_profile_id, p.name as profile, lots.total_weight as weight, CASE WHEN lots.total_weight > 0 THEN lots.quantity_bags ELSE 0 END as bags'),
            'movements' => DB::table('stock_movements as m')
                ->join('green_coffee_lots as lots', fn ($join) => $join->on('lots.id', '=', 'm.green_coffee_lot_id')->on('lots.main_company_id', '=', 'm.main_company_id'))
                ->leftJoin('sensory_profiles as p', fn ($join) => $join->on('p.id', '=', 'lots.sensory_profile_id')->on('p.main_company_id', '=', 'lots.main_company_id'))
                ->where('m.main_company_id', $companyId)
                ->selectRaw('m.id, m.created_at as event_at, m.type as status, m.weight, m.reason, lots.reference, lots.origin, lots.sensory_profile_id, p.name as profile'),
            'laboratory' => DB::table('cupping_sessions as s')
                ->leftJoin('cupping_profiles as p', fn ($join) => $join->on('p.id', '=', 's.cupping_profile_id')->on('p.main_company_id', '=', 's.main_company_id'))
                ->where('s.main_company_id', $companyId)
                ->selectRaw('s.id, COALESCE(s.started_at, s.created_at) as event_at, s.title as reference, s.status, s.cupping_profile_id, p.name as profile')
                ->selectSub(DB::table('cupping_items as i')->whereColumn('i.cupping_session_id', 's.id')
                    ->where('i.main_company_id', $companyId)->selectRaw('COUNT(*)'), 'cups')
                ->selectSub($this->evaluations($companyId)->selectRaw('COUNT(*)'), 'evaluations')
                ->selectSub($this->evaluations($companyId)->selectRaw('AVG(' . Cup::REPORT_SCORE_SQL . ')'), 'score'),
            'roasting' => DB::table('roasting_batches as b')
                ->join('roast_demands as d', fn ($join) => $join->on('d.id', '=', 'b.roast_demand_id')->on('d.main_company_id', '=', 'b.main_company_id'))
                ->leftJoin('machines as m', fn ($join) => $join->on('m.id', '=', 'd.machine_id')->on('m.main_company_id', '=', 'd.main_company_id'))
                ->leftJoin('sensory_profiles as p', fn ($join) => $join->on('p.id', '=', 'd.sensory_profile_id')->on('p.main_company_id', '=', 'd.main_company_id'))
                ->where('b.main_company_id', $companyId)
                ->selectRaw('b.id, COALESCE(b.finished_at, b.started_at, b.created_at) as event_at, d.reference, b.batch_number, d.machine_id, m.name as machine, d.sensory_profile_id, p.name as profile, b.status, b.weight_in as weight, b.weight_out, CASE WHEN b.weight_in > 0 THEN 100.0 * b.weight_out / b.weight_in END as yield_pct'),
        };

        return DB::query()->fromSub($query, 'report');
    }

    private function evaluations(int $companyId): Builder
    {
        return DB::table('cups as c')->join('cupping_items as i', 'i.id', '=', 'c.cupping_item_id')
            ->where('c.main_company_id', $companyId)->where('i.main_company_id', $companyId)->whereColumn('i.cupping_session_id', 's.id')
            ->where(fn ($q) => $q->whereNull('c.is_invalid')->orWhere('c.is_invalid', false));
    }

    public function period(Builder $query, ?string $from, ?string $through): Builder
    {
        if ($from) {
            $query->where('event_at', '>=', OperationalTime::day($from)->utc());
        }
        if ($through) {
            $query->where('event_at', '<', OperationalTime::day($through)->addDay()->utc());
        }

        return $query;
    }

    public function statuses(string $type): array
    {
        return match ($type) {
            'stock' => ['available' => __('Com saldo'), 'empty' => __('Sem saldo')],
            'movements' => ['in' => __('Entrada'), 'out' => __('Saída'), 'adjustment' => __('Ajuste')],
            'laboratory' => ['aberto' => __('Aberto'), 'finalizado' => __('Finalizado')],
            'roasting' => ['pending' => __('Pendente'), 'roasting' => __('Em torra'), 'finished' => __('Concluído'), 'discarded' => __('Descartado')],
        };
    }
}
