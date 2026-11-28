<?php

namespace Tests\Feature;

use App\Models\GreenCoffeeLot;
use App\Models\Machine;
use App\Models\MainCompany;
use App\Models\RoastDemand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebRoastingTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_roast_records_stock_and_finishes_each_cycle_once(): void
    {
        [$operator, $machine, $lot] = $this->fixture();
        $demand = $this->createDemand($operator, $machine, $lot);
        [$first, $second] = $demand->batches()->orderBy('batch_number')->get();

        $this->assertEquals(52, $lot->fresh()->total_weight);
        $this->assertDatabaseHas('stock_movements', [
            'green_coffee_lot_id' => $lot->id, 'type' => 'out', 'weight' => 8,
        ]);
        $this->get(route('roasting.index'))->assertOk()->assertSee('Iniciar torra');
        $this->postJson(route('roasting.batches.finish', $first), ['weight_out' => 3.5])->assertStatus(409);
        $start = $this->postJson(route('roasting.batches.start', $first))->assertOk()->json('started_at');
        $this->postJson(route('roasting.batches.start', $first))->assertOk()->assertJsonPath('started_at', $start);
        $this->postJson(route('roasting.batches.start', $second))->assertStatus(409);
        $this->postJson(route('roasting.batches.finish', $first), ['weight_out' => 5])->assertStatus(422);
        $finish = ['weight_out' => '3,40', 'notes' => 'Primeiro ciclo', 'is_special' => true];
        $this->postJson(route('roasting.batches.finish', $first), $finish)->assertOk();
        $this->postJson(route('roasting.batches.finish', $first), $finish)->assertOk();

        $this->assertSame('roasting', $demand->fresh()->status);
        $this->assertEquals(3.4, $first->fresh()->weight_out);
        $this->assertTrue($first->fresh()->is_special_tour);
        $this->assertSame(1, $machine->fresh()->current_roasts);

        $this->postJson(route('roasting.batches.start', $second))->assertOk();
        $this->postJson(route('roasting.batches.finish', $second), ['weight_out' => 3.6])->assertOk();
        $this->assertSame('finished', $demand->fresh()->status);
        $this->assertSame(2, $machine->fresh()->current_roasts);
        $stats = $this->getJson(route('roasting.stats', ['machine_id' => $machine->id, 'period' => 'S']))->assertOk();
        $this->assertEquals(8, array_sum($stats->json('chart.machine')));
    }

    public function test_web_split_edit_discard_and_clean_keep_the_machine_and_demands_consistent(): void
    {
        [$operator, $machine, $lot] = $this->fixture();
        $demand = $this->createDemand($operator, $machine, $lot);
        $this->postJson(route('roasting.demands.split', $demand), ['num_remaining' => '0'])->assertStatus(422);
        $this->postJson(route('roasting.demands.split', $demand), ['num_remaining' => 1])->assertOk();
        $newDemand = RoastDemand::where('machine_id', $machine->id)->where('id', '!=', $demand->id)->sole();
        $originalCycle = $demand->batches()->sole();
        $movedCycle = $newDemand->batches()->sole();

        $this->assertEquals(4, $demand->fresh()->total_weight_requested);
        $this->assertEquals(4, $newDemand->total_weight_requested);
        $this->assertSame(1, $movedCycle->batch_number);
        $this->assertEquals(52, $lot->fresh()->total_weight);
        $this->postJson(route('roasting.update-order'), [
            'machine_id' => $machine->id, 'order' => [['id' => $newDemand->id], ['id' => $demand->id]],
        ])->assertOk();
        $this->assertSame(1, $newDemand->fresh()->position);
        $this->postJson(route('roasting.batches.edit', $movedCycle), ['notes' => 'Amostra', 'is_special' => true])->assertOk();
        $this->assertSame('Amostra', $movedCycle->fresh()->notes);
        $this->postJson(route('roasting.batches.discard', $originalCycle), ['justification' => 'Controle'])->assertOk();
        $this->assertSame('finished', $demand->fresh()->status);
        $this->assertSame('Controle', $originalCycle->fresh()->justification);
        $this->get(route('roasting.index'))->assertOk()->assertSee('Ciclos descartados: 1');

        $machine->update(['current_roasts' => 7]);
        $this->postJson(route('roasting.machines.clean', $machine), ['notes' => 'Limpeza de teste'])->assertOk();
        $this->assertSame(0, $machine->fresh()->current_roasts);
        $this->assertSame('Limpeza de teste', $machine->cleaningLogs()->sole()->notes);
    }

    public function test_web_roasting_checks_machine_capacity_balance_permissions_and_company(): void
    {
        [$operator, $machine, $lot] = $this->fixture();
        $this->actingAs($operator)->postJson(route('roasting.store'), $this->demandData($operator, $machine, $lot, 5))
            ->assertJsonValidationErrors('partial_weight'); // 4 kg mais 1 kg, abaixo da capacidade mínima.
        $this->postJson(route('roasting.store'), $this->demandData($operator, $machine, $lot, 64))
            ->assertJsonValidationErrors('total_weight');
        $this->assertEquals(60, $lot->fresh()->total_weight);
        $this->assertDatabaseCount('roast_demands', 0);

        $demand = $this->createDemand($operator, $machine, $lot);
        $cycle = $demand->batches()->first();
        $viewer = $this->user($operator->mainCompany, 'roast_view');
        $this->actingAs($viewer)->get(route('roasting.index'))->assertOk()->assertDontSee('Iniciar torra');
        $this->postJson(route('roasting.batches.start', $cycle))->assertForbidden();

        [$otherOperator] = $this->fixture('88888888888888');
        $this->actingAs($otherOperator)->postJson(route('roasting.batches.start', $cycle))->assertNotFound();
        $this->assertSame('pending', $cycle->fresh()->status);
    }

    private function createDemand(User $operator, Machine $machine, GreenCoffeeLot $lot): RoastDemand
    {
        $this->actingAs($operator)->post(route('roasting.store'), $this->demandData($operator, $machine, $lot, 8))
            ->assertRedirect(route('roasting.index', ['machine_id' => $machine->id]));

        return RoastDemand::where('machine_id', $machine->id)->sole();
    }

    private function demandData(User $operator, Machine $machine, GreenCoffeeLot $lot, int $total): array
    {
        return [
            'green_coffee_lot_id' => $lot->id, 'sensory_profile_id' => $lot->sensory_profile_id,
            'machine_id' => $machine->id, 'mestre_user_id' => $operator->id, 'roast_level' => 'Torra Média',
            'total_weight' => $total, 'partial_weight' => 4,
        ];
    }

    private function fixture(string $cnpj = '99999999999999'): array
    {
        $company = MainCompany::create(['cnpj' => $cnpj, 'name' => 'Teste de torrefação', 'mod_roast' => true]);
        $operator = $this->user($company, 'roast_full');
        $machine = $company->machines()->create([
            'name' => 'Torrador de teste', 'brand' => 'Teste', 'model' => 'Teste',
            'min_capacity' => 2, 'max_capacity' => 5, 'cleaning_threshold' => 15,
        ]);
        $profile = $company->sensoryProfiles()->create(['name' => 'Perfil de teste', 'roast_intensity' => 'Média']);
        $lot = $operator->greenCoffeeLots()->create([
            'main_company_id' => $company->id, 'sensory_profile_id' => $profile->id,
            'reference' => 'LOTE-TESTE', 'origin' => 'Fazenda de teste',
            'quantity_bags' => 1, 'unit_weight' => 60, 'total_weight' => 60,
        ]);

        return [$operator, $machine, $lot];
    }

    private function user(MainCompany $company, string $permission): User
    {
        $profile = $company->profiles()->create(['name' => $permission, 'permissions' => [$permission => true]]);

        return $company->users()->create([
            'name' => 'Operador de teste', 'username' => $permission, 'profile_id' => $profile->id,
            'password' => bcrypt('teste'), 'is_active' => true,
        ]);
    }
}
