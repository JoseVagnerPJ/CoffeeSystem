<?php

namespace Tests\Feature;

use App\Models\MainCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompanyModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_saves_module_flags_only_when_dependencies_are_valid(): void
    {
        $admin = $this->user('99999999999999', ['dev_access' => true]);
        $company = $admin->mainCompany;
        $company->update(['mod_stock' => true, 'mod_lab' => true, 'mod_roast' => true]);
        $this->actingAs($admin);

        $this->get(route('master.companies.index'))->assertOk()
            ->assertSee('create-module-ecommerce')->assertSee('edit-module-warehouse')->assertSee('edit-module-roast')
            ->assertDontSee('edit-module-farms')->assertDontSee('edit-module-emporium')
            ->assertSee('create-module-lab')->assertSee('edit-module-lab');

        $update = route('master.companies.update', $company->id);
        $this->putJson($update, ['name' => 'Nome rejeitado', 'module_stock' => '0', 'module_roast' => '1', 'module_lab' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors('modules');
        $this->assertSame('Empresa de teste', $company->fresh()->name);
        $this->assertTrue($company->fresh()->mod_stock);
        $this->putJson($update, [
            'name' => $company->name, 'module_roasting' => '0', 'module_stock' => '1', 'module_roast' => '1', 'module_lab' => '1',
            'module_warehouse' => '0', 'module_ecommerce' => '0',
        ])->assertOk();
        $this->getJson(route('master.companies.json', $company->id))
            ->assertOk()->assertJsonPath('modules_active', ['lab']);
        $menu = $this->actingAs($admin->fresh())->get(route('reports.index'))->assertOk();
        $this->assertMatchesRegularExpression('~<a class="sidebar-module sidebar-item"\s+href="/laboratory"~', $menu->getContent());
        $this->post(route('modules.select', 'lab'))->assertRedirect(route('modules.show', 'lab'));
        $this->get(route('modules.show', 'lab'))->assertRedirect(route('laboratorio'));
        $this->get(route('laboratorio'))->assertOk()
            ->assertDontSee('title="Estoque Verde"', false)->assertDontSee('title="Gestão de Torras"', false)
            ->assertSee('title="Laboratório"', false)->assertSee('title="Cupping"', false)
            ->assertSee('<title>Cupping | Q-Grader</title>', false)
            ->assertDontSee('sidebar-module-roasting')->assertDontSee('sidebar-module-farms')
            ->assertSessionHas('work_module.' . $company->id, 'lab');
        $this->getJson('/api/cupping/sessions')->assertOk();
    }

    public function test_master_hides_inactive_roasting_submodules_and_can_save_all_modules_active(): void
    {
        $admin = $this->user('99999999999999', ['dev_access' => true]);
        $company = $admin->mainCompany;
        $company->update(['mod_roasting' => false, 'mod_stock' => true, 'mod_roast' => true, 'mod_lab' => true]);
        $this->actingAs($admin);

        $details = route('master.companies.json', $company->id);
        $this->getJson($details)->assertOk()->assertJsonPath('modules_active', ['lab', 'warehouse', 'ecommerce']);

        $update = route('master.companies.update', $company->id);
        $payload = [
            '_method' => 'PUT', 'name' => $company->name, 'is_cooperative' => '0',
            'module_roasting' => '1', 'module_stock' => '1', 'module_roast' => '1', 'module_lab' => '1',
            'module_warehouse' => '1', 'module_ecommerce' => '1',
        ];
        $this->post($update, $payload, ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('redirect', route('master.companies.index', [], false));
        $this->getJson($details)->assertOk()
            ->assertJsonPath('modules_active', ['roasting', 'lab', 'warehouse', 'ecommerce', 'stock', 'roast']);

        $payload['module_roasting'] = '0';
        unset($payload['module_stock'], $payload['module_roast']);
        $this->post($update, $payload, ['Accept' => 'application/json'])->assertOk();
        $this->assertDatabaseHas('main_companies', [
            'id' => $company->id, 'mod_roasting' => false, 'mod_stock' => false, 'mod_roast' => false, 'mod_lab' => true,
        ]);
    }

    public function test_disabled_modules_are_hidden_and_cannot_be_reopened_by_url(): void
    {
        $admin = $this->user('99999999999999', ['dev_access' => true]);
        $operator = $this->user('88888888888888', ['all_access' => true]);
        $company = $operator->mainCompany;
        $farmId = DB::table('farm_units')->insertGetId(['main_company_id' => $company->id, 'name' => 'Fazenda Central']);
        $this->actingAs($operator)->withSession(['work_module.' . $company->id => 'farms']);
        $this->get(route('registries.index'))->assertOk()
            ->assertSee('sidebar-module-warehouse')->assertSee('sidebar-module-ecommerce')->assertSee('Fornecedores')
            ->assertDontSee('sidebar-module-farms')->assertDontSee('sidebar-module-emporium')->assertDontSee('Fazendas e Talhões')
            ->assertSessionMissing('work_module.' . $company->id);
        $this->get('/modules/farms')->assertNotFound();
        $this->get('/modules/farms/' . $farmId)->assertNotFound();
        $this->post('/modules/emporium')->assertNotFound();
        $this->get('/modules/emporium')->assertNotFound();
        $this->get('/registries/farms')->assertNotFound();
        $this->post('/registries/farms')->assertNotFound();

        $this->actingAs($admin)->putJson(route('master.companies.update', $company->id), [
            'name' => $company->name, 'module_roasting' => '0', 'module_roast' => '0', 'module_stock' => '0',
            'module_lab' => '0', 'module_warehouse' => '0', 'module_ecommerce' => '0',
        ])->assertOk();

        $this->actingAs($operator->fresh())->withSession(['work_module.' . $company->id => 'warehouse']);
        $this->get(route('registries.index'))->assertOk()
            ->assertDontSee('sidebarModulesHeading')->assertDontSee('Fazendas e Talhões')->assertSee('Cadastros')
            ->assertSessionMissing('work_module.' . $company->id);

        $this->post(route('modules.select', 'ecommerce'))->assertForbidden();
        $this->get(route('modules.show', 'warehouse'))->assertForbidden();
        $this->get(route('estoque.index'))->assertForbidden();
        $this->get(route('roasting.index'))->assertForbidden();
        $this->get(route('modules.show', 'lab'))->assertForbidden();
        $this->get(route('laboratorio'))->assertForbidden();
        $this->getJson('/api/cupping/sessions')->assertForbidden();
        $this->assertDatabaseHas('farm_units', ['id' => $farmId]);
    }

    public function test_creation_checks_dependencies_and_legacy_companies_keep_existing_access(): void
    {
        $admin = $this->user('99999999999999', ['dev_access' => true]);
        $company = $admin->mainCompany;
        $company->update(['mod_stock' => true]);
        $this->actingAs($admin);

        $this->putJson(route('master.companies.update', $company->id), [
            'name' => 'Empresa antiga', 'module_stock' => '1', 'module_roast' => '0', 'module_ecommerce' => '0',
        ])->assertOk();
        $this->assertTrue($company->fresh()->mod_stock);
        $this->assertFalse($company->fresh()->mod_roast);

        $newCompany = ['name' => 'Nova empresa', 'cnpj' => '77777777777777', 'module_roasting' => '1', 'module_stock' => '1'];
        $this->postJson(route('master.companies.store'), $newCompany)
            ->assertStatus(422)->assertJsonValidationErrors('modules');
        $this->assertDatabaseMissing('main_companies', ['cnpj' => $newCompany['cnpj']]);
        $this->postJson(route('master.companies.store'), $newCompany + ['module_roast' => '1', 'module_warehouse' => '0'])
            ->assertOk();
        $this->assertDatabaseHas('main_companies', ['cnpj' => $newCompany['cnpj'], 'mod_stock' => true, 'mod_roast' => true, 'mod_warehouse' => false]);
    }

    public function test_master_creates_and_updates_cooperative_status(): void
    {
        $admin = $this->user('99999999999999', ['dev_access' => true]);
        $this->actingAs($admin);
        $this->assertFalse($admin->mainCompany->is_cooperative);

        $this->get(route('master.companies.index'))->assertOk()
            ->assertSee('id="createCompanyCooperative"', false)->assertSee('id="viewCompanyCooperative"', false);

        $cnpj = '77777777777777';
        $this->postJson(route('master.companies.store'), [
            'name' => 'Cooperativa de teste', 'cnpj' => $cnpj, 'is_cooperative' => '1',
        ])->assertOk();
        $company = MainCompany::where('cnpj', $cnpj)->firstOrFail();
        $details = route('master.companies.json', $company->id);
        $update = route('master.companies.update', $company->id);

        $this->getJson($details)->assertOk()->assertJsonPath('is_cooperative', true);
        $this->putJson($update, ['name' => $company->name, 'is_cooperative' => 'cooperativa'])
            ->assertStatus(422)->assertJsonValidationErrors('is_cooperative');
        $this->putJson($update, ['name' => 'Nome atualizado'])->assertOk();
        $this->assertTrue($company->fresh()->is_cooperative);

        $this->putJson($update, ['name' => 'Nome atualizado', 'is_cooperative' => '0'])->assertOk();
        $this->getJson($details)->assertOk()->assertJsonPath('is_cooperative', false);
    }

    private function user(string $cnpj, array $permissions): User
    {
        $company = MainCompany::create(['name' => 'Empresa de teste', 'cnpj' => $cnpj]);
        $profile = $company->profiles()->create(['name' => 'Operador', 'permissions' => $permissions]);

        return $company->users()->create([
            'name' => 'Usuário de teste',
            'username' => 'operador',
            'profile_id' => $profile->id,
            'password' => bcrypt('test'),
            'is_active' => true,
        ]);
    }
}
