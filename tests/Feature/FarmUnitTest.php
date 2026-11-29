<?php

namespace Tests\Feature;

use App\Models\MainCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_farms_are_registered_and_listed_for_their_own_company(): void
    {
        $editor = $this->user('99999999999999', ['farm_full' => true]);
        $other = $this->user('88888888888888', ['farm_full' => true]);
        $index = route('registries.farm-units.index');
        $store = route('registries.farm-units.store');

        $this->actingAs($other)->post($store, ['name' => 'Fazenda de outra empresa'])->assertRedirect($index);
        $this->actingAs($editor)->get(route('registries.index'))->assertOk()->assertSee($index);
        $this->post($store, [
            'name' => 'Fazenda da empresa',
            'total_area_ha' => 80.5,
            'city' => 'Carmo de Minas',
            'state' => 'MG',
            'latitude' => -22.12,
            'longitude' => -45.14,
            'has_processing' => '0',
            'notes' => 'Envia o café para outra unidade.',
            'main_company_id' => $other->main_company_id,
        ])->assertRedirect($index);

        $this->assertDatabaseHas('farm_units', [
            'main_company_id' => $editor->main_company_id,
            'name' => 'Fazenda da empresa',
            'has_processing' => false,
        ]);
        $this->get($index)->assertOk()->assertSee('Fazenda da empresa')
            ->assertSee('Envia o café para outra unidade.')->assertDontSee('Fazenda de outra empresa');
        $this->assertDatabaseCount('farms', 0);
    }

    public function test_farm_creation_checks_permissions_and_inconsistent_fields(): void
    {
        $editor = $this->user('99999999999999', ['farm_full' => true]);
        $viewer = $this->user('88888888888888', ['farm_view' => true]);
        $index = route('registries.farm-units.index');
        $store = route('registries.farm-units.store');

        $this->actingAs($viewer)->get($index)->assertOk()->assertDontSee('Nova Fazenda');
        $this->post($store, ['name' => 'Fazenda sem permissão'])->assertForbidden();
        $this->actingAs($editor)->from($index)->post($store, [
            'name' => 'Fazenda inválida',
            'total_area_ha' => 5,
            'latitude' => -22,
        ])->assertRedirect($index)->assertSessionHasErrorsIn('farm', ['longitude']);
        $this->post($store, ['name' => 'Nome único'])->assertRedirect($index);
        $this->from($index)->post($store, ['name' => 'Nome único'])->assertSessionHasErrorsIn('farm', ['name']);
        $this->assertDatabaseCount('farm_units', 1);
    }

    public function test_plot_areas_sum_to_the_farm_coffee_area_and_ignore_unproductive_area(): void
    {
        $editor = $this->user('99999999999999', ['farm_full' => true]);
        $other = $this->user('88888888888888', ['farm_full' => true]);
        $this->actingAs($editor);
        $farm = $editor->mainCompany->farmUnits()->create(['name' => 'Fazenda dos talhões']);
        $otherFarm = $other->mainCompany->farmUnits()->create(['name' => 'Outra fazenda']);
        $index = route('registries.farm-units.index', ['tab' => 'plots']);
        $store = route('registries.farm-units.plots.store');

        $this->post($store, [
            'farm_unit_id' => $farm->id,
            'name' => 'Talhão Norte',
            'productive_area_ha' => '10.25',
            'has_unproductive_area' => '1',
            'unproductive_area_ha' => '3.25',
        ])->assertRedirect($index);
        $this->post($store, [
            'farm_unit_id' => $farm->id,
            'name' => 'Talhão Sul',
            'productive_area_ha' => '4.75',
            'has_unproductive_area' => '0',
            'unproductive_area_ha' => '99',
        ])->assertRedirect($index);
        $this->from($index)->post($store, [
            'farm_unit_id' => $otherFarm->id,
            'name' => 'Talhão indevido',
            'productive_area_ha' => '12',
            'has_unproductive_area' => '0',
        ])->assertSessionHasErrorsIn('plot', ['farm_unit_id']);

        $this->assertDatabaseHas('farm_plots', ['name' => 'Talhão Norte', 'unproductive_area_ha' => 3.25]);
        $this->assertDatabaseHas('farm_plots', ['name' => 'Talhão Sul', 'unproductive_area_ha' => null]);
        $this->assertDatabaseCount('farm_plots', 2);
        $this->get($index)->assertOk()->assertSee('Talhão Norte')->assertDontSee('Outra fazenda');
        $this->get(route('registries.farm-units.index'))->assertOk()
            ->assertViewHas('farms', fn ($farms) => (float) $farms->first()->productive_area_ha === 15.0)
            ->assertDontSee('name="coffee_area_ha"', false);
    }

    public function test_farm_and_plot_edits_and_deletion_are_scoped_to_the_company(): void
    {
        $editor = $this->user('99999999999999', ['farm_full' => true]);
        $other = $this->user('88888888888888', ['farm_full' => true]);
        $farm = $editor->mainCompany->farmUnits()->create(['name' => 'Fazenda Central', 'total_area_ha' => 30, 'has_processing' => true, 'city' => 'Lavras', 'state' => 'MG']);
        $plot = $farm->plots()->create(['name' => 'Talhão Central', 'productive_area_ha' => 10, 'has_unproductive_area' => true, 'unproductive_area_ha' => 2]);
        $otherFarm = $other->mainCompany->farmUnits()->create(['name' => 'Fazenda privada']);
        $otherPlot = $otherFarm->plots()->create(['name' => 'Talhão privado', 'productive_area_ha' => 20]);
        $this->actingAs($editor);
        $this->get(route('modules.show', 'farms'))->assertOk()->assertSee('Fazenda Central')->assertSee('1 talhão')->assertDontSee('Fazenda privada');
        $this->get(route('modules.farms.show', $farm->id))->assertOk()->assertSee('Talhão Central');
        $this->get(route('modules.farms.show', $otherFarm->id))->assertNotFound();
        $this->get(route('registries.farm-units.index', ['tab' => 'plots']))
            ->assertOk()->assertSee('Fazenda Central (Lavras/MG)')->assertDontSee('@selected', false);
        $this->patch(route('registries.farm-units.update', $farm->id), ['name' => 'Fazenda Central', 'city' => 'Lavras'])->assertRedirect();
        $this->patch(route('registries.farm-units.plots.update', $plot->id), [
            'farm_unit_id' => $farm->id, 'name' => 'Talhão editado', 'productive_area_ha' => 12, 'has_unproductive_area' => '0',
        ])->assertRedirect();
        $this->assertDatabaseHas('farm_plots', ['id' => $plot->id, 'name' => 'Talhão editado', 'unproductive_area_ha' => null]);
        $this->delete(route('registries.farm-units.plots.destroy', $otherPlot->id))->assertNotFound();
        $this->delete(route('registries.farm-units.destroy', $otherFarm->id))->assertNotFound();
        $this->delete(route('registries.farm-units.destroy', $farm->id))->assertRedirect();
        $this->assertDatabaseMissing('farm_plots', ['id' => $plot->id]);
        $this->assertDatabaseHas('farm_plots', ['id' => $otherPlot->id]);
    }

    private function user(string $cnpj, array $permissions): User
    {
        $company = MainCompany::create(['name' => 'Empresa de teste', 'cnpj' => $cnpj]);
        $profile = $company->profiles()->create(['name' => 'Fazendas', 'permissions' => $permissions]);

        return $company->users()->create([
            'name' => 'Usuário de fazendas',
            'username' => 'fazendas',
            'profile_id' => $profile->id,
            'password' => bcrypt('test'),
            'is_active' => true,
        ]);
    }
}
