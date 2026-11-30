<?php

namespace Tests\Feature;

use App\Models\MainCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupplierRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_pairs_are_unique_and_unlinking_preserves_other_origins(): void
    {
        $user = $this->operator('11111111111111', ['supplier_full' => true]);
        $company = $user->mainCompany;
        $producer = $company->producers()->create(['name' => 'Joana do Café']);
        $farm = $company->farms()->create(['name' => 'Fazenda Leste', 'altitude' => 1100]);
        $otherFarm = $company->farms()->create(['name' => 'Fazenda Oeste', 'altitude' => 1200]);
        $buyer = $company->companies()->create(['name' => 'Cooperativa das Montanhas']);
        $this->actingAs($user);

        $link = function (string $source, int $sourceId, string $target, int $targetId) {
            $this->get(route('registries.suppliers.capture', [$source, $sourceId]))->assertRedirect();
            return $this->post(route('registries.suppliers.link', [$target, $targetId]));
        };

        $link('producer', $producer->id, 'farm', $farm->id)->assertSessionHas('success');
        $link('producer', $producer->id, 'farm', $farm->id)->assertSessionHas('error', 'Esse vínculo já existe.');
        $link('producer', $producer->id, 'farm', $otherFarm->id)->assertSessionHas('success');
        $link('farm', $farm->id, 'company', $buyer->id)->assertSessionHas('success');
        $link('farm', $farm->id, 'company', $buyer->id)->assertSessionHas('error', 'Esse vínculo já existe.');
        $link('producer', $producer->id, 'company', $buyer->id)->assertSessionHas('success');
        $link('producer', $producer->id, 'company', $buyer->id)->assertSessionHas('error', 'Esse vínculo já existe.');
        $this->assertDatabaseCount('origin_links', 4);

        // A listagem também consolida vínculos repetidos criados antes desta versão.
        DB::table('origin_links')->insert(['main_company_id' => $company->id, 'producer_id' => $producer->id, 'farm_id' => $farm->id]);
        $index = route('registries.suppliers.index');
        $this->get($index)->assertOk()->assertSee('Via fazenda: Cooperativa das Montanhas')
            ->assertSee('Desvincular Fazenda Leste')
            ->assertViewHas('producers', fn ($items) => $items->first()->farms->count() === 2);
        $this->get(route('registries.suppliers.index', ['tab' => 'farms']))->assertOk()
            ->assertSeeInOrder(['data-sort-value="Fazenda Leste"', 'Joana do Café', 'Cooperativa das Montanhas'], false);
        $this->get(route('registries.suppliers.index', ['tab' => 'companies']))->assertOk()
            ->assertSeeInOrder([
                'data-sort-value="Cooperativa das Montanhas"', 'Fazenda Leste',
                'Produtores via fazenda: Joana do Café', 'Vínculo direto: Joana do Café',
            ], false);
        $this->delete(route('registries.suppliers.unlink', ['producer', $producer->id, 'company', $buyer->id]))
            ->assertSessionHas('success', 'Vínculo removido.');
        $this->get($index)->assertOk()->assertSee('Via fazenda: Cooperativa das Montanhas')
            ->assertSee('Produtores via fazenda: Joana do Café')->assertDontSee('Vínculo direto: Joana do Café');
        $this->delete(route('registries.suppliers.unlink', ['producer', $producer->id, 'farm', $farm->id]))->assertSessionHas('success');
        $this->get($index)->assertOk()->assertDontSee('Via fazenda: Cooperativa das Montanhas')
            ->assertDontSee('Produtores via fazenda: Joana do Café');

        $this->assertDatabaseMissing('origin_links', ['producer_id' => $producer->id, 'farm_id' => $farm->id]);
        $this->assertDatabaseHas('origin_links', ['producer_id' => $producer->id, 'farm_id' => $otherFarm->id]);
        $this->assertDatabaseHas('origin_links', ['farm_id' => $farm->id, 'company_id' => $buyer->id]);
        $this->assertDatabaseHas('supplier_changes', [
            'action' => 'unlinked', 'supplier_type' => 'producer', 'supplier_id' => $producer->id,
            'related_type' => 'farm', 'related_id' => $farm->id, 'actor_id' => $user->id,
        ]);
    }

    public function test_supplier_edits_keep_identifiers_and_record_the_responsible_operator(): void
    {
        $user = $this->operator('11111111111111', ['supplier_full' => true]);
        $company = $user->mainCompany;
        $producer = $company->producers()->create(['name' => 'Nome anterior']);
        $farm = $company->farms()->create(['name' => 'Fazenda de teste', 'altitude' => 1200]);
        $buyer = $company->companies()->create(['name' => 'Empresa externa', 'cnpj' => '00000000000001', 'country' => 'Brasil']);
        $this->actingAs($user);

        $this->post(route('registries.suppliers.update', ['producer', $producer->id]), [
            '_method' => 'PATCH', 'name' => 'Nome atualizado', 'contact' => '55555',
        ], ['Accept' => 'application/json'])->assertOk();
        $this->patch(route('registries.suppliers.update', ['farm', $farm->id]), [
            'name' => $farm->name, 'altitude' => '1225.50', 'is_international' => '1', 'city_ext' => 'Pitalito', 'country' => 'Colômbia',
        ])->assertRedirect(route('registries.suppliers.index', ['tab' => 'farms']));
        $this->patch(route('registries.suppliers.update', ['company', $buyer->id]), [
            'name' => 'Empresa atualizada', 'cnpj' => $buyer->cnpj, 'action_type' => 'Exportadora',
        ])->assertRedirect(route('registries.suppliers.index', ['tab' => 'companies']));
        $this->patch(route('registries.suppliers.update', ['company', $buyer->id]), [
            'name' => 'Empresa atualizada', 'cnpj' => $buyer->cnpj, 'action_type' => 'Exportadora',
        ])->assertRedirect();

        $this->assertSame('Nome atualizado', $producer->fresh()->name);
        $this->assertSame('Pitalito', $farm->fresh()->city);
        $this->assertSame('Empresa atualizada', $buyer->fresh()->name);
        $this->assertSame('Brasil', $buyer->fresh()->country);
        $this->assertDatabaseCount('supplier_changes', 3);
        $this->get(route('registries.suppliers.index'))->assertOk()
            ->assertSee('ID #' . $producer->id)
            ->assertSee('Última edição por ' . $user->name);
    }

    public function test_supplier_writes_require_full_permission_and_respect_the_company(): void
    {
        $editor = $this->operator('11111111111111', ['supplier_full' => true]);
        $viewer = $this->operator('22222222222222', ['supplier_view' => true]);
        $producer = $editor->mainCompany->producers()->create(['name' => 'Produtor restrito']);
        $farm = $viewer->mainCompany->farms()->create(['name' => 'Fazenda de outra empresa', 'altitude' => 1200]);
        $this->actingAs($viewer)->get(route('registries.suppliers.index'))->assertOk()->assertDontSee('Produtor restrito');
        $this->patch(route('registries.suppliers.update', ['producer', $producer->id]), ['name' => 'Acesso indevido'])->assertForbidden();
        $this->actingAs($editor)->get(route('registries.suppliers.capture', ['producer', $producer->id]))->assertRedirect();
        $this->post(route('registries.suppliers.link', ['farm', $farm->id]))->assertNotFound();
        $this->delete(route('registries.suppliers.unlink', ['producer', $producer->id, 'farm', $farm->id]))->assertNotFound();
        $this->patch(route('registries.suppliers.update', ['farm', $farm->id]), ['name' => 'Acesso indevido'])->assertNotFound();
        $this->assertDatabaseCount('origin_links', 0);
    }

    private function operator(string $cnpj, array $permissions): User
    {
        $company = MainCompany::create(['name' => 'Unidade de teste', 'cnpj' => $cnpj]);
        $profile = $company->profiles()->create(['name' => 'Equipe', 'permissions' => $permissions]);

        return $company->users()->create([
            'name' => 'Maria Operadora', 'username' => 'operadora', 'password' => bcrypt('test'),
            'profile_id' => $profile->id, 'is_active' => true,
        ]);
    }
}
