<?php

namespace Tests\Feature;

use App\Models\CuppingProfile;
use App\Models\Cup;
use App\Models\MainCompany;
use App\Models\User;
use App\Support\OperationalReports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QTasterWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_app_uses_the_laboratory_permissions_and_session(): void
    {
        $url = route('laboratory.q-taster.index');
        $this->get($url)->assertRedirect();

        $company = MainCompany::create(['name' => 'Empresa de prova', 'cnpj' => '12345678901234', 'mod_lab' => true]);
        $taster = $this->makeUser($company, 'provador', ['lab_view' => true]);

        $this->actingAs($taster)->get(route('laboratorio'))
            ->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Q-Taster | Q-Grader')->assertSessionHas('work_module.' . $company->id, 'lab');
        $this->getJson(route('laboratory.q-taster.sessions'))->assertOk()->assertJsonCount(0);
        $this->postJson(route('laboratory.q-taster.store'), [])->assertForbidden();

        $company->update(['mod_lab' => false]);
        $this->actingAs($taster->fresh())->get($url)->assertForbidden();
    }

    public function test_tasters_can_create_join_submit_and_reopen_a_completed_session(): void
    {
        $company = MainCompany::create(['name' => 'Empresa de prova', 'cnpj' => '12345678901234', 'mod_lab' => true]);
        $owner = $this->makeUser($company, 'responsavel', ['lab_full' => true]);
        $taster = $this->makeUser($company, 'provador', ['lab_view' => true]);
        $profile = CuppingProfile::create(['name' => 'Prova simplificada', 'main_company_id' => $company->id]);

        $this->actingAs($owner)->getJson(route('laboratory.q-taster.profiles'))
            ->assertOk()->assertJsonFragment(['id' => $profile->id, 'name' => $profile->name]);
        $session = $this->postJson(route('laboratory.q-taster.store'), [
            'title' => 'Mesa cega',
            'cupping_profile_id' => $profile->id,
            'is_blind' => true,
            'items' => [['position' => 1, 'is_avulso' => true, 'nickname' => 'Origem reservada']],
        ])->assertCreated()->json();
        $this->assertArrayNotHasKey('nickname', $session['items'][0]);
        $id = $session['id'];
        $item = $session['items'][0]['id'];

        $detail = route('laboratory.q-taster.show', $id);
        $send = route('laboratory.q-taster.finish');
        $grades = ['evaluations' => [[
            'cupping_item_id' => $item, 'sweetness' => 8.25, 'acidity' => 8, 'body' => 7,
            'aftertaste' => 8, 'tags' => 'Chocolate, Floral', 'observations' => 'Finalização longa',
        ]]];

        $this->actingAs($taster)->postJson(route('laboratory.q-taster.join', $id))->assertOk();
        $openSession = $this->getJson($detail)->assertOk()->assertJsonPath('users_count', 2)->json();
        $this->assertArrayNotHasKey('nickname', $openSession['items'][0]);
        $this->postJson($send, $grades)->assertCreated();
        $this->getJson($detail)->assertOk()->assertJsonPath('status', 'aberto');

        $this->actingAs($owner)->postJson($send, $grades)->assertCreated();
        $this->postJson($send, $grades)->assertCreated();
        $this->getJson($detail)->assertOk()->assertJsonPath('status', 'finalizado')
            ->assertJsonPath('items.0.nickname', 'Origem reservada');
        $this->assertDatabaseCount('cups', 2);
        $this->assertDatabaseHas('cups', [
            'cupping_item_id' => $item, 'user_id' => $taster->id, 'sweetness' => 8.25, 'observations' => 'Finalização longa',
        ]);
        $this->assertDatabaseHas('tags', ['main_company_id' => $company->id, 'name' => 'Chocolate']);

        $anotherCompany = MainCompany::create(['name' => 'Outra empresa', 'cnpj' => '43210987654321', 'mod_lab' => true]);
        $other = $this->makeUser($anotherCompany, 'outro-provador', ['lab_full' => true]);
        $this->actingAs($other)->getJson(route('laboratory.q-taster.sessions'))->assertOk()->assertJsonCount(0);
        $this->getJson($detail)->assertNotFound();
        $this->postJson($send, $grades)->assertStatus(422);
    }

    public function test_quick_results_and_individual_sca_can_be_saved_and_reported_independently(): void
    {
        $company = MainCompany::create(['name' => 'Empresa de prova', 'cnpj' => '12345678901234', 'mod_lab' => true]);
        $user = $this->makeUser($company, 'provador', ['lab_full' => true]);
        $profiles = CuppingProfile::where('main_company_id', $company->id)->whereNotNull('preset')->get()->keyBy('preset');
        $this->assertSame('Avaliação Rápida', $profiles['quick']->name);
        $this->assertTrue($profiles['sca']->supportsScaForm());
        CuppingProfile::provisionDefaults($company->id);
        $this->assertSame(2, CuppingProfile::where('main_company_id', $company->id)->count());
        $this->actingAs($user)->delete(route('registries.cupping-profiles.destroy', $profiles['quick']))
            ->assertSessionHas('error');

        $session = $this->postJson(route('laboratory.q-taster.store'), [
            'title' => 'Triagem de café',
            'cupping_profile_id' => $profiles['quick']->id,
            'items' => [
                ['position' => 1, 'is_avulso' => true],
                ['position' => 2, 'is_avulso' => true],
                ['position' => 3, 'is_avulso' => true],
            ],
        ])->assertCreated()->json();
        [$first, $second, $third] = array_column($session['items'], 'id');
        $send = route('laboratory.q-taster.finish');
        $classification = ['cupping_item_id' => $second, 'beverage_classification' => 'Riado',
            'affected_cups' => 3, 'all_cups_affected' => false];
        $this->postJson($send, ['evaluations' => [['cupping_item_id' => $first, 'beverage_classification' => 'Especial']]])
            ->assertStatus(422);
        $this->postJson($send, ['evaluations' => [[
            'cupping_item_id' => $first, 'beverage_classification' => 'Bebida Dura', 'quick_score' => 69,
        ]]])->assertStatus(422);
        $this->postJson($send, ['evaluations' => [[
            'cupping_item_id' => $second, 'beverage_classification' => 'Riozona', 'all_cups_affected' => false,
        ]]])->assertStatus(422);
        $this->postJson($send, ['evaluations' => [$classification + ['prepared_cups' => 2]]])->assertStatus(422);
        $this->postJson($send, ['evaluations' => [[
            'cupping_item_id' => $first, 'quick_score' => 85, 'beverage_classification' => 'Especial',
        ], $classification + ['prepared_cups' => 5], [
            'cupping_item_id' => $third, 'beverage_classification' => 'Riozona', 'all_cups_affected' => true,
        ] ]])->assertCreated();

        $evaluation = Cup::where('cupping_item_id', $first)->firstOrFail();
        $this->assertSame(85.0, $evaluation->report_score);
        $this->assertNull(Cup::where('cupping_item_id', $second)->firstOrFail()->report_score);
        $this->assertDatabaseHas('cups', [
            'cupping_item_id' => $third, 'beverage_classification' => 'Riozona',
            'all_cups_affected' => true, 'affected_cups' => null,
        ]);
        $this->getJson(route('laboratory.q-taster.show', $session['id']))
            ->assertOk()->assertJsonPath('status', 'finalizado');
        $this->get(route('laboratory.cupping-info', $second))->assertOk()
            ->assertSee('3 de 5 xícaras · Riado')->assertDontSee('Imprimir ficha SCA');
        $this->get(route('laboratory.session-info', $session['id']))->assertOk()
            ->assertSee('Em mesas de Avaliação Rápida, preencha o Protocolo SCA Completo e exporte a ficha nos detalhes da xícara.')
            ->assertDontSee('Gerar ficha SCA');

        $pdf = route('laboratory.cupping-pdf', [
            $session['id'], 'target' => 'user_' . $user->id, 'cupping_item_id' => $first,
        ]);
        $this->get($pdf)->assertNotFound();
        $sca = ['fragrance_aroma' => 8.25, 'uniformity' => 10, 'sweetness' => 10, 'clean_cup' => 10]
            + array_fill_keys(array_values(CuppingProfile::SCORE_FIELDS), 7.75)
            + ['roast_level' => 2, 'defects_cups' => 0, 'defects_intensity' => 0,
                'fragrance_dry' => 3, 'fragrance_break' => 4, 'acidity_intensity' => 4, 'body_level' => 3];
        $detail = route('laboratory.q-taster.cup-sca', $evaluation);
        $this->patchJson($detail, ['sca' => ['flavor' => 8]])->assertStatus(422);
        $other = $this->makeUser($company, 'outro', ['lab_view' => true]);
        $this->actingAs($other)->patchJson($detail, ['sca' => $sca])->assertNotFound();
        $this->actingAs($user)->patchJson($detail, ['sca' => $sca])->assertNoContent();
        $evaluation->item->evaluations()->create([
            'main_company_id' => $company->id, 'user_id' => $other->id, 'beverage_classification' => 'Rio',
        ]);

        $this->assertSame(84.75, $evaluation->fresh()->sca_score);
        $this->assertSame(85.0, $evaluation->fresh()->quick_score);
        $this->assertEquals(85, (new OperationalReports())->query('laboratory', $company->id)->value('score'));
        $this->get(route('laboratory.cupping-info', $first))->assertOk()
            ->assertSee('Imprimir ficha SCA')->assertSee('85,00')->assertSee('84,75')
            ->assertSee('value="user_' . $user->id . '"', false)
            ->assertDontSee('value="user_' . $other->id . '"', false);
        $response = $this->get($pdf)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(1, preg_match_all('~/Type /Page\b~', $response->getContent()));
        $this->get(route('laboratory.cupping-pdf', [$session['id'], 'target' => 'user_' . $user->id]))
            ->assertNotFound();
        $this->get(route('laboratory.cupping-pdf', [
            $session['id'], 'target' => 'user_' . $other->id, 'cupping_item_id' => $first,
        ]))->assertNotFound();

        $full = $this->postJson(route('laboratory.q-taster.store'), [
            'title' => 'Mesa com SCA em todas as xícaras', 'cupping_profile_id' => $profiles['sca']->id,
            'items' => [['position' => 1, 'is_avulso' => true]],
        ])->assertCreated()->json();
        $fullItem = $full['items'][0]['id'];
        $this->postJson($send, ['evaluations' => [['cupping_item_id' => $fullItem, 'quick_score' => 85]]])->assertStatus(422);
        $this->postJson($send, ['evaluations' => [['cupping_item_id' => $fullItem, 'sca' => $sca]]])->assertCreated();
        $this->assertSame(84.75, Cup::where('cupping_item_id', $fullItem)->firstOrFail()->report_score);
    }

    public function test_custom_profile_validates_and_records_only_its_enabled_sca_fields(): void
    {
        $company = MainCompany::create(['name' => 'Empresa de prova', 'cnpj' => '12345678901234', 'mod_lab' => true]);
        $user = $this->makeUser($company, 'provador', ['lab_full' => true]);
        $profile = CuppingProfile::create([
            'name' => 'Protocolo de compra', 'main_company_id' => $company->id,
            'eval_sweetness' => true, 'eval_acidity' => true, 'show_intensity_scales' => true,
        ] + array_fill_keys(array_merge(array_keys(CuppingProfile::SCORE_FIELDS), CuppingProfile::TECHNICAL_FLAGS), false));

        $session = $this->actingAs($user)->postJson(route('laboratory.q-taster.store'), [
            'title' => 'Mesa de compra', 'cupping_profile_id' => $profile->id,
            'items' => [['position' => 1, 'is_avulso' => true]],
        ])->assertCreated()->json();
        $item = $session['items'][0]['id'];
        $send = route('laboratory.q-taster.finish');
        $this->postJson($send, ['evaluations' => [['cupping_item_id' => $item, 'sca' => [
            'sweetness' => 1.05, 'acidity' => 5.33, 'acidity_intensity' => 3,
        ]]]])->assertStatus(422)->assertJsonValidationErrors(['sweetness', 'acidity']);
        $this->postJson($send, ['evaluations' => [['cupping_item_id' => $item, 'sca' => [
            'sweetness' => 6, 'acidity' => 7.25, 'acidity_intensity' => 3, 'body' => 9,
        ]]]])->assertCreated();

        $cup = Cup::where('cupping_item_id', $item)->firstOrFail();
        $this->assertEqualsCanonicalizing(['sweetness', 'acidity', 'acidity_intensity'], $cup->captured_sca_fields);
        $this->assertSame(6.0, $cup->sweetness);
        $this->assertSame(7.25, $cup->acidity);
        $this->assertSame(93.25, $cup->report_score);
        $this->get(route('laboratory.cupping-pdf', [$session['id'], 'target' => 'user_' . $user->id]))
            ->assertNotFound();
    }

    private function makeUser(MainCompany $company, string $username, array $permissions): User
    {
        $access = $company->profiles()->create(['name' => $username, 'permissions' => $permissions]);

        return $company->users()->create([
            'name' => $username, 'username' => $username, 'profile_id' => $access->id,
            'password' => bcrypt('teste'), 'is_active' => true,
        ]);
    }
}
