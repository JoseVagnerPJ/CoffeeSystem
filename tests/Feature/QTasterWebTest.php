<?php

namespace Tests\Feature;

use App\Models\CuppingProfile;
use App\Models\Cup;
use App\Models\CuppingSession;
use App\Models\MainCompany;
use App\Models\Sample;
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

        $this->postJson(route('laboratory.q-taster.join', $id))->assertOk();
        $resumed = $this->getJson($detail)->assertOk()
            ->assertJsonPath('own_finished', true)
            ->assertJsonPath('items.0.own_evaluation.sweetness', 8.25);
        $this->assertArrayNotHasKey('evaluations', $resumed->json('items.0'));
        $edited = $grades;
        $edited['evaluations'][0]['sweetness'] = 8.5;
        $this->postJson($send, $edited + ['editing_existing' => true])->assertCreated();
        $this->assertDatabaseCount('cups', 1);
        $this->assertDatabaseCount('cup_evaluation_revisions', 0);

        $this->actingAs($owner)->postJson($send, $grades)->assertCreated();
        $this->postJson($send, $grades)->assertCreated();
        $this->getJson($detail)->assertOk()->assertJsonPath('status', 'finalizado')
            ->assertJsonPath('items.0.nickname', 'Origem reservada');
        $this->assertDatabaseCount('cups', 2);
        $this->assertDatabaseHas('cups', [
            'cupping_item_id' => $item, 'user_id' => $taster->id, 'sweetness' => 8.5, 'observations' => 'Finalização longa',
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
        $this->assertSame('Avaliação Sensorial', $profiles['sensory']->name);
        $this->assertSame(3, CuppingProfile::where('main_company_id', $company->id)->count());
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
            ->assertSee('Em mesas de Avaliação Rápida, preencha o Protocolo SCA Completo e exporte a ficha nos detalhes do lote.')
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
        $this->getJson(route('laboratory.q-taster.show', $session['id']))->assertOk()
            ->assertJsonPath('pdf_protocols.sca', 'Protocolo SCA Completo')
            ->assertJsonPath('items.0.pdf_targets.user_' . $user->id, $user->name);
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
        $this->travelTo(now()->startOfMinute());
        $this->postJson($send, ['evaluations' => [['cupping_item_id' => $fullItem, 'sca' => $sca]]])->assertCreated();
        $fullEvaluation = Cup::where('cupping_item_id', $fullItem)->firstOrFail();
        $this->assertSame(84.75, $fullEvaluation->report_score);
        $this->travel(5)->minutes();
        $newSca = ['fragrance_aroma' => 9.25] + $sca;
        $revise = route('laboratory.q-taster.evaluation.edit', $fullEvaluation);
        $this->actingAs($other)->patchJson($revise, ['sca' => $newSca])->assertNotFound();
        $this->actingAs($user)->patchJson($revise, ['sca' => $newSca])->assertNoContent();
        $this->patchJson($revise, ['sca' => $newSca])->assertNoContent();

        $this->assertSame(85.75, $fullEvaluation->fresh()->report_score);
        $revision = $fullEvaluation->revisions()->sole();
        $this->assertTrue($revision->previous_at->eq($fullEvaluation->updated_at));
        $this->assertSame(300, $revision->previous_at->diffInSeconds($revision->edited_at));
        $this->getJson(route('laboratory.q-taster.show', $full['id']))->assertOk()
            ->assertJsonPath('items.0.evaluations.0.revisions.0.previous_scores.score', 84.75)
            ->assertJsonPath('items.0.evaluations.0.revisions.0.current_scores.score', 85.75);
        $this->get(route('laboratory.cupping-info', $fullItem))->assertOk()
            ->assertSee('Avaliação editada')->assertSee('Editar minha avaliação')
            ->assertSee('84,75')->assertSee('85,75');
        $this->travelBack();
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

    public function test_sensory_profile_records_descriptors_by_attribute_and_renders_the_lot_wheel(): void
    {
        $company = MainCompany::create(['name' => 'Empresa de prova', 'cnpj' => '12345678901234', 'mod_lab' => true]);
        $owner = $this->makeUser($company, 'provador', ['lab_full' => true]);
        $other = $this->makeUser($company, 'outro', ['lab_view' => true]);
        $profile = CuppingProfile::where('main_company_id', $company->id)->where('preset', CuppingProfile::SENSORY)->sole();
        $session = $this->actingAs($owner)->postJson(route('laboratory.q-taster.store'), [
            'title' => 'Mesa sensorial', 'cupping_profile_id' => $profile->id,
            'items' => [['position' => 1, 'is_avulso' => true]],
        ])->assertCreated()->json();
        $item = $session['items'][0]['id'];
        $show = route('laboratory.q-taster.show', $session['id']);
        $this->getJson($show)->assertOk()->assertJsonPath('sensory_catalog.attributes.acidity.label', 'Tipo de acidez');
        $this->actingAs($other)->postJson(route('laboratory.q-taster.join', $session['id']))->assertOk();
        $this->actingAs($owner);

        $visitor = \App\Models\CuppingSession::findOrFail($session['id'])->visitors()
            ->create(['name' => 'Visitante', 'cpf' => '12345678900']);
        $this->withSession(['visitor_id' => $visitor->id])
            ->get(route('visitor.evaluation', $session['uuid']))->assertOk()->assertSee('Tipo de acidez');

        $scores = ['acidity' => 8.75, 'defects_cups' => 0, 'defects_intensity' => 0]
            + array_fill_keys(array_diff(CuppingProfile::SCORE_FIELDS, CuppingProfile::CUP_COUNT_FIELDS), 7.5);
        $send = route('laboratory.q-taster.finish');
        $grade = ['cupping_item_id' => $item, 'sca' => $scores];
        $this->postJson($send, ['evaluations' => [$grade + ['sensory_descriptors' => ['acidity' => ['chocolate']]]]])
            ->assertStatus(422)->assertJsonValidationErrors('sensory_descriptors');
        $this->postJson($send, ['evaluations' => [$grade + [
            'sensory_descriptors' => ['acidity' => ['citric'], 'flavor' => ['orange'], 'aftertaste' => ['orange']],
        ]]])->assertCreated();
        $defaults = Cup::where('cupping_item_id', $item)->where('user_id', $owner->id)->sole();
        foreach (CuppingProfile::CUP_COUNT_FIELDS as $field) {
            $this->assertSame(10.0, (float) $defaults->$field);
        }
        $this->actingAs($other)->postJson($send, ['evaluations' => [[
            'cupping_item_id' => $item, 'sca' => ['sweetness' => 0] + $scores,
            'sensory_descriptors' => ['acidity' => ['citric'], 'flavor' => ['chocolate']],
        ]]])->assertCreated();

        $this->getJson($show)->assertOk()->assertJsonPath('status', 'finalizado')
            ->assertJsonFragment(['acidity' => ['citric'], 'aftertaste' => ['orange'], 'flavor' => ['orange']]);
        $this->assertSame(0.0, (float) Cup::where('cupping_item_id', $item)->where('user_id', $other->id)->sole()->sweetness);
        $modal = $this->get(route('laboratory.cupping-info', $item))->assertOk()
            ->assertSee('sensory-wheel-middle')->assertSee('var(--sensory-neutral)')
            ->assertSee('Roda de sabores')->assertSee('Cítrica (2/2)')->assertSee('Laranja (1/2)')
            ->assertSee('Chocolate (1/2)')->assertDontSee('Imprimir ficha SCA');
        $this->assertMatchesRegularExpression('/class="sensory-wheel-label[^"]*"\s+style="[^"]+">Cítrica<\/span>/u', $modal->getContent());
        $this->assertMatchesRegularExpression('/class="sensory-wheel-label"\s+style="[^"]+">Adstringente<\/span>/u', $modal->getContent());
        $this->get(route('laboratory.cupping-pdf', [$session['id'], 'target' => 'user_' . $other->id, 'cupping_item_id' => $item]))
            ->assertNotFound();
    }

    public function test_quick_lot_can_record_sensory_details_and_switch_to_complete_sca(): void
    {
        $company = MainCompany::create(['name' => 'Empresa de prova', 'cnpj' => '12345678901234', 'mod_lab' => true]);
        $owner = $this->makeUser($company, 'provador', ['lab_full' => true]);
        $profile = CuppingProfile::where('main_company_id', $company->id)->where('preset', CuppingProfile::QUICK)->sole();
        $session = $this->actingAs($owner)->postJson(route('laboratory.q-taster.store'), [
            'title' => 'Mesa rápida com prova sensorial', 'cupping_profile_id' => $profile->id,
            'items' => [['position' => 1, 'is_avulso' => true]],
        ])->assertCreated()->json();
        $show = route('laboratory.q-taster.show', $session['id']);
        $this->getJson($show)->assertOk()->assertJsonPath('sensory_profile.preset', CuppingProfile::SENSORY);

        $item = $session['items'][0]['id'];
        $quick = ['quick_score' => 85, 'beverage_classification' => 'Especial'];
        $scores = array_fill_keys(array_diff(CuppingProfile::SCORE_FIELDS, CuppingProfile::CUP_COUNT_FIELDS), 8)
            + ['defects_cups' => 0, 'defects_intensity' => 0];
        $this->postJson(route('laboratory.q-taster.finish'), ['evaluations' => [
            $quick + ['cupping_item_id' => $item, 'detailed_protocol' => 'sensory', 'sca' => $scores,
                'sensory_descriptors' => ['acidity' => ['citric']]],
        ]])->assertCreated();

        $cup = Cup::where('cupping_item_id', $item)->sole();
        $this->assertSame(86.0, $cup->sensory_score);
        $this->assertSame(85.0, $cup->report_score);
        $this->assertNull($cup->sca_score);
        $pdf = route('laboratory.cupping-pdf', [$session['id'], 'target' => 'user_' . $owner->id, 'cupping_item_id' => $item]);
        $this->get($pdf)->assertNotFound();
        $this->get(route('laboratory.cupping-info', $item))->assertOk()
            ->assertSee('Avaliação Sensorial')->assertSee('Cítrica')->assertDontSee('Imprimir ficha SCA');

        $edit = route('laboratory.q-taster.evaluation.edit', $cup);
        $this->patchJson($edit, ['quick' => $quick, 'detailed_protocol' => 'sensory', 'sca' => $scores])
            ->assertNoContent();
        $this->assertSame([], $cup->fresh()->sensory_descriptors);
        $this->get($pdf)->assertNotFound();
        $this->patchJson($edit, [
            'quick' => $quick, 'detailed_protocol' => 'sca',
            'sca' => $scores + ['roast_level' => 1, 'fragrance_dry' => 3, 'fragrance_break' => 3,
                'acidity_intensity' => 3, 'body_level' => 3],
        ])->assertNoContent();
        $this->assertNull($cup->fresh()->sensory_score);
        $this->assertSame(86.0, $cup->fresh()->sca_score);
        $this->get($pdf)->assertOk();
    }

    public function test_complete_sca_defaults_to_seventy_two_and_enforces_sixty_point_floor(): void
    {
        $company = MainCompany::create(['name' => 'Empresa de prova', 'cnpj' => '12345678901234', 'mod_lab' => true]);
        $owner = $this->makeUser($company, 'provador', ['lab_full' => true]);
        $profile = CuppingProfile::where('main_company_id', $company->id)->where('preset', CuppingProfile::SCA)->sole();
        $session = $this->actingAs($owner)->postJson(route('laboratory.q-taster.store'), [
            'title' => 'Mesa SCA', 'cupping_profile_id' => $profile->id,
            'items' => [['position' => 1, 'is_avulso' => true], ['position' => 2, 'is_avulso' => true]],
        ])->assertCreated()->json();
        [$first, $second] = array_column($session['items'], 'id');
        $tech = ['roast_level' => 1, 'fragrance_dry' => 3, 'fragrance_break' => 4, 'acidity_intensity' => 3, 'body_level' => 2,
            'defects_cups' => 0, 'defects_intensity' => 0];
        $this->postJson(route('laboratory.q-taster.finish'), ['evaluations' => [
            ['cupping_item_id' => $first, 'sca' => $tech],
            ['cupping_item_id' => $second, 'sca' => ['sweetness' => 0, 'defects_cups' => 5, 'defects_intensity' => 4] + $tech],
        ]])->assertCreated();
        $cups = Cup::whereIn('cupping_item_id', [$first, $second])->orderBy('cupping_item_id')->get();
        $this->assertSame(72.0, $cups[0]->sca_score);
        $this->assertSame(6.0, $cups[0]->acidity);
        $this->assertSame(10.0, $cups[0]->sweetness);
        $this->assertSame(60.0, $cups[1]->sca_score);
        $this->assertSame(0.0, $cups[1]->sweetness);
        $this->assertSame(20.0, $cups[1]->defects);
    }

    public function test_new_lots_default_to_manual_and_only_link_a_unique_sample_from_the_company(): void
    {
        $company = MainCompany::create(['name' => 'Empresa de prova', 'cnpj' => '12345678901234', 'mod_lab' => true]);
        $foreign = MainCompany::create(['name' => 'Outra empresa', 'cnpj' => '43210987654321']);
        $owner = $this->makeUser($company, 'provador', ['lab_full' => true]);
        $attributes = ['receipt_date' => '2026-12-01', 'variety' => 'Catuaí', 'drying_process' => 'Natural',
            'origin_type' => MainCompany::class, 'origin_id' => $company->id];
        $sample = Sample::create(['main_company_id' => $company->id, 'name' => 'Amostra Única'] + $attributes);
        foreach (range(1, 2) as $duplicate) {
            Sample::create(['main_company_id' => $company->id, 'name' => 'Nome repetido'] + $attributes);
        }
        $foreignSample = Sample::create(['main_company_id' => $foreign->id, 'name' => 'Amostra externa',
            'origin_id' => $foreign->id] + $attributes);
        $profile = CuppingProfile::where('main_company_id', $company->id)->where('preset', CuppingProfile::SCA)->sole();
        $data = ['title' => 'Mesa de teste', 'cupping_profile_id' => $profile->id, 'items' => [
            ['position' => 1, 'variety' => 'Bourbon'],
            ['position' => 2, 'sample_name' => 'Amostra Única'],
            ['position' => 3, 'sample_name' => 'Nome repetido'],
            ['position' => 4, 'sample_name' => 'Amostra externa'],
        ]];

        $this->actingAs($owner)->post(route('laboratory.store'), $data)->assertRedirect(route('laboratorio'));
        $this->postJson(route('laboratory.q-taster.store'), $data)->assertCreated();
        foreach (CuppingSession::with('items')->get() as $session) {
            $items = $session->items->keyBy('position');
            $this->assertEquals(1, $items[1]->is_avulso);
            $this->assertSame('Lote 1', $items[1]->nickname);
            $this->assertSame('Bourbon', $items[1]->variety);
            $this->assertEquals(0, $items[2]->is_avulso);
            $this->assertSame($sample->id, $items[2]->sample_id);
            $this->assertSame('Catuaí', $items[2]->variety);
            $this->assertNull($items[3]->sample_id);
            $this->assertNull($items[4]->sample_id);
        }

        $data['items'] = [['position' => 1, 'sample_id' => $foreignSample->id]];
        foreach (['laboratory.store', 'laboratory.q-taster.store'] as $route) {
            $this->postJson(route($route), $data)->assertUnprocessable()
                ->assertJsonValidationErrors('items.0.sample_id');
        }
        $this->assertDatabaseCount('cupping_sessions', 2);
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
