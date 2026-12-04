<?php

namespace Tests\Feature;

use App\Models\CuppingProfile;
use App\Models\MainCompany;
use App\Models\User;
use App\Support\OperationalTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationalReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_clears_the_active_module_and_reports_preserves_the_selection(): void
    {
        $user = $this->stockUser('99999999999999');
        $this->actingAs($user)
            ->post(route('modules.select', 'warehouse'))
            ->assertRedirect(route('modules.show', 'warehouse'));
        $this->get(route('modules.show', 'warehouse'))->assertOk()->assertViewIs('modules.empty');

        $sessionKey = 'work_module.' . $user->main_company_id;
        $this->get(route('reports.index'))->assertOk()->assertSessionHas($sessionKey, 'warehouse');
        $this->get(route('inicio'))->assertOk()->assertViewIs('dashboard.index')->assertSessionMissing($sessionKey)
            ->assertViewHas('presets', fn ($presets) => isset($presets['1 dia'], $presets['6 meses'], $presets['1 ano'], $presets['Geral']));
        $this->get(route('reports.index'))->assertOk()->assertSessionMissing($sessionKey);
        $this->get(route('reports.index', ['type' => 'laboratory']))->assertForbidden();
        $this->get(route('reports.index', ['type' => 'roasting', 'output' => 'csv']))->assertForbidden();
    }

    public function test_general_period_includes_old_movements_and_single_day_uses_hours(): void
    {
        $user = $this->stockUser('99999999999999');
        $this->actingAs($user);
        $today = OperationalTime::now()->startOfDay();
        $this->lot($user, 'LOTE', 65, $today->subYears(2)->utc()->toDateTimeString());
        $lot = $user->greenCoffeeLots()->firstOrFail();
        foreach ([[$today->subYears(2), 10], [$today->addHours(9), 5]] as [$date, $weight]) {
            $movement = $user->stockMovements()->make([
                'main_company_id' => $user->main_company_id,
                'green_coffee_lot_id' => $lot->id,
                'type' => 'out',
                'weight' => $weight,
                'reason' => 'Teste de período',
            ]);
            $movement->created_at = $date->utc();
            $movement->save();
        }

        $this->get(route('inicio', ['range' => 'all']))->assertOk()->assertViewHas('period', [])
            ->assertViewHas('charts', fn ($charts) => $charts['movements']['totals']['out'] === 15);
        $this->get(route('inicio', ['start_date' => $today->toDateString(), 'end_date' => $today->toDateString()]))
            ->assertOk()->assertViewHas('charts', function ($charts) {
                $movements = $charts['movements'];
                return $movements['totals']['out'] === 5 && $movements['labels'][9] === '09:00'
                    && $movements['values']['out'][9] === 5;
            });
    }

    public function test_roasting_module_opens_green_stock_when_the_user_can_access_both(): void
    {
        $user = $this->stockUser('99999999999999');
        $user->mainCompany->update(['mod_roast' => true]);
        $user->profile->update(['permissions' => ['green_coffee_view' => true, 'roast_view' => true]]);
        $user->refresh();

        $menu = $this->actingAs($user)->get(route('reports.index'))->assertOk();
        $this->assertMatchesRegularExpression('~<a class="sidebar-module sidebar-item"\s+href="/green-coffee"~', $menu->getContent());
        $this->get(route('estoque.index'))->assertOk()->assertSessionHas('work_module.' . $user->main_company_id, 'roasting');

        $this->post(route('modules.select', 'roasting'))
            ->assertRedirect(route('modules.show', 'roasting'));
        $this->get(route('modules.show', 'roasting'))->assertRedirect(route('estoque.index'));

        $user->profile->update(['permissions' => ['roast_view' => true]]);
        $menu = $this->actingAs($user->refresh())->get(route('inicio'))->assertOk();
        $this->assertMatchesRegularExpression('~<a class="sidebar-module sidebar-item"\s+href="/roasting"~', $menu->getContent());
        $this->actingAs($user->refresh())->get(route('modules.show', 'roasting'))
            ->assertRedirect(route('roasting.index'));
    }

    public function test_stock_report_filters_preview_print_and_csv_to_the_same_company_and_period(): void
    {
        $user = $this->stockUser('99999999999999');
        $other = $this->stockUser('88888888888888');
        $this->lot($user, 'LOTE-DA-EMPRESA', 65, '2026-11-29 02:59:59');
        $this->lot($user, 'LOTE-ZERADO', 0, '2026-11-28 12:00:00');
        $this->lot($user, 'LOTE-FORA-DO-PERIODO', 80, '2026-11-29 03:00:00');
        $this->lot($other, 'LOTE-DE-OUTRA-EMPRESA', 80, '2026-11-28 12:00:00');
        $filters = [
            'type' => 'stock',
            'start_date' => '2026-11-28',
            'end_date' => '2026-11-28',
            'status' => 'available',
            'min_weight' => 60,
        ];
        $this->actingAs($user);

        foreach ([[], ['output' => 'print']] as $output) {
            $this->get(route('reports.index', $filters + $output), ['X-Timezone' => 'America/Sao_Paulo'])
                ->assertOk()->assertSee('LOTE-DA-EMPRESA')->assertDontSee('LOTE-ZERADO')
                ->assertDontSee('LOTE-FORA-DO-PERIODO')->assertDontSee('LOTE-DE-OUTRA-EMPRESA');
        }
        $csv = $this->get(route('reports.index', $filters + ['output' => 'csv']), ['X-Timezone' => 'America/Sao_Paulo'])
            ->assertOk()->assertDownload('q-grader-stock.csv')->streamedContent();
        $this->assertStringContainsString('LOTE-DA-EMPRESA', $csv);
        $this->assertStringNotContainsString('LOTE-ZERADO', $csv);
        $this->assertStringNotContainsString('LOTE-FORA-DO-PERIODO', $csv);
        $this->assertStringNotContainsString('LOTE-DE-OUTRA-EMPRESA', $csv);
    }

    private function stockUser(string $cnpj): User
    {
        $company = MainCompany::create(['name' => 'Empresa de teste', 'cnpj' => $cnpj, 'mod_stock' => true]);
        $profile = $company->profiles()->create(['name' => 'Estoque', 'permissions' => ['green_coffee_view' => true]]);

        return $company->users()->create([
            'name' => 'Usuário de estoque',
            'username' => 'estoque',
            'profile_id' => $profile->id,
            'password' => bcrypt('test'),
            'is_active' => true,
        ]);
    }

    public function test_detailed_laboratory_report_lists_only_cups_from_the_filtered_tables(): void
    {
        $user = $this->stockUser('99999999999999');
        $user->mainCompany->update(['mod_lab' => true]);
        $user->profile->update(['permissions' => ['lab_view' => true]]);
        $user->refresh();
        $profile = CuppingProfile::create(['main_company_id' => $user->main_company_id, 'name' => 'SCA para teste']);
        foreach (['finalizado' => 'Mesa filtrada', 'aberto' => 'Mesa excluída'] as $status => $title) {
            $session = $user->cuppingSessions()->create([
                'main_company_id' => $user->main_company_id,
                'cupping_profile_id' => $profile->id,
                'title' => $title,
                'session_date' => '2026-11-28',
                'status' => $status,
                'started_at' => '2026-11-28 12:05:00',
                'finished_at' => $status === 'finalizado' ? '2026-11-28 13:35:00' : null,
            ]);
            foreach ([2, 1] as $position) {
                $session->items()->create([
                    'main_company_id' => $user->main_company_id,
                    'position' => $position,
                    'nickname' => "Xícara {$status} {$position}",
                    'is_avulso' => true,
                ]);
            }
        }

        $this->actingAs($user);
        $parameters = ['type' => 'laboratory', 'status' => 'finalizado'];
        $this->get(route('reports.index', $parameters))
            ->assertOk()->assertSee('Mesa filtrada')->assertDontSee('Xícara finalizado 1')
            ->assertDontSee('<th scope="col">Média SCA</th>', false)
            ->assertSee('iframe', false);
        $this->get(route('reports.index', $parameters + ['output' => 'print']))
            ->assertOk()->assertDontSee('<th scope="col">Média SCA</th>', false);
        $csv = $this->get(route('reports.index', $parameters + ['output' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('Média SCA', $csv);

        foreach ([[], ['output' => 'print']] as $output) {
            $response = $this->get(route('reports.index', $parameters + $output + ['layout' => 'detail']), [
                'X-Timezone' => 'America/Sao_Paulo',
            ]);
            $response->assertOk()
                ->assertSeeInOrder(['Mesa filtrada', 'Xícara finalizado 1', 'Xícara finalizado 2'])
                ->assertSeeInOrder(['Horário de início', '28/11/2026 09:05', 'Horário de fim', '28/11/2026 10:35'])
                ->assertDontSee('Mesa excluída')->assertDontSee('Xícara aberto 1');
            if ($output) {
                $response->assertSee('Filtros aplicados')->assertSee('window.print()', false);
            }
        }

        $this->get(route('reports.index', ['type' => 'laboratory', 'status' => 'aberto', 'layout' => 'detail']))
            ->assertOk()->assertSeeInOrder(['Horário de fim', '—', 'Xícara aberto 1']);
    }

    public function test_laboratory_activity_counts_cups_in_local_periods_with_one_range_query(): void
    {
        $user = $this->stockUser('99999999999999');
        $user->mainCompany->update(['mod_lab' => true]);
        $user->profile->update(['permissions' => ['lab_view' => true]]);
        $profile = CuppingProfile::create(['main_company_id' => $user->main_company_id, 'name' => 'SCA']);
        $session = $user->cuppingSessions()->make([
            'main_company_id' => $user->main_company_id,
            'cupping_profile_id' => $profile->id,
            'title' => 'Mesa da noite',
            'session_date' => '2026-11-28',
        ]);
        $session->created_at = '2026-11-29 02:15:00';
        $session->save();
        foreach ([1, 2] as $position) {
            $session->items()->create(['main_company_id' => $user->main_company_id, 'position' => $position]);
        }

        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-11-29 03:40:00', 'UTC'));
        DB::enableQueryLog();
        try {
            $this->actingAs($user->fresh())
                ->get(route('laboratorio'), ['X-Timezone' => 'America/Sao_Paulo'])
                ->assertOk()
                ->assertViewHas('stats', fn ($stats) => count($stats) === 30 && array_slice($stats, -2) === [
                    ['label' => '28/11', 'sessions_count' => 1, 'cups_count' => 2],
                    ['label' => '29/11', 'sessions_count' => 0, 'cups_count' => 0],
                ]);

            $activityQueries = collect(DB::getQueryLog())->filter(fn ($entry) =>
                str_contains($entry['query'], 'cupping_sessions') && preg_match('/created_at["`]?\s*>=/i', $entry['query'])
            );
            $this->assertCount(1, $activityQueries);

            $this->get(route('laboratorio', ['chart_filter' => 'D']), ['X-Timezone' => 'Asia/Kolkata'])
                ->assertOk()
                ->assertViewHas('stats', fn ($stats) => count($stats) === 24 && array_slice($stats, -3) === [
                    ['label' => '07:00', 'sessions_count' => 1, 'cups_count' => 2],
                    ['label' => '08:00', 'sessions_count' => 0, 'cups_count' => 0],
                    ['label' => '09:00', 'sessions_count' => 0, 'cups_count' => 0],
                ]);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
            $this->travelBack();
        }
    }

    private function lot(User $user, string $reference, int $weight, string $receivedAt): void
    {
        $lot = $user->greenCoffeeLots()->make([
            'main_company_id' => $user->main_company_id,
            'reference' => $reference,
            'origin' => 'Fazenda de teste',
            'quantity_bags' => 1,
            'unit_weight' => 60,
            'total_weight' => $weight,
        ]);
        $lot->created_at = $receivedAt;
        $lot->save();
    }
}
