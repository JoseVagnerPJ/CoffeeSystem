<?php

namespace Tests\Feature;

use App\Models\Cup;
use App\Models\CuppingProfile;
use App\Models\MainCompany;
use App\Support\ScaProtocolPdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery\MockInterface;
use Tests\TestCase;

class ScaProtocolPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_profile_exports_all_cups_evaluated_by_the_selected_taster(): void
    {
        [$taster, $session] = $this->makeCuppingSession(8);
        $evaluatedItems = $session->items()->orderBy('position')->limit(7)->get();
        foreach ($evaluatedItems as $item) {
            $item->evaluations()->create([
                'main_company_id' => $taster->main_company_id,
                'user_id' => $taster->id,
                'fragrance_aroma' => 8.25,
                'captured_sca_fields' => ['fragrance_aroma'],
            ]);
        }

        $export = $this->actingAs($taster)->get(route('laboratory.session-info', $session))
            ->assertOk()->assertSee('Gerar ficha SCA')
            ->assertSee('O PDF inclui apenas os lotes avaliados no protocolo pelo provador selecionado.');
        $this->assertMatchesRegularExpression('/<option\s+selected\s+value="user_' . $taster->id . '">/', $export->getContent());
        $this->assertMatchesRegularExpression('/<option value="sca"\s+selected\s*>/', $export->getContent());
        $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'user_' . $taster->id, 'protocol' => 'unknown']))
            ->assertStatus(400);

        $this->partialMock(ScaProtocolPdf::class, function (MockInterface $mock) use ($evaluatedItems) {
            $mock->shouldReceive('render')->once()->withArgs(fn ($exportedSession, $name, $evaluations) =>
                $exportedSession->items->modelKeys() === $evaluatedItems->modelKeys() && $evaluations->count() === 7
            )->passthru();
        });
        $response = $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'user_' . $taster->id]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="Ficha_SCA_Mesa_' . $session->id . '.pdf"');

        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(2, preg_match_all('~/Type /Page\b~', $pdf));
        $this->assertSame(2, preg_match_all('~/Subtype /Image\b~', $pdf));
        $this->assertStringNotContainsString('/SMask', $pdf);
    }

    public function test_custom_profile_without_a_complete_evaluation_cannot_export_sca(): void
    {
        [$taster, $session] = $this->makeCuppingSession(1, ['show_fragrance_scales' => false]);
        $item = $session->items()->firstOrFail();
        $item->evaluations()->create([
            'main_company_id' => $taster->main_company_id,
            'user_id' => $taster->id,
        ]);

        $this->actingAs($taster)->get(route('laboratory.session-info', $session))
            ->assertOk()->assertDontSee('Gerar PDF resumido')->assertDontSee('Gerar ficha SCA')
            ->assertSee('Nenhum lote avaliado no Protocolo SCA Completo nesta mesa.');
        $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'user_' . $taster->id, 'format' => 'summary']))
            ->assertNotFound();
        $this->get(route('laboratory.cupping-pdf', [
            $session, 'target' => 'user_' . $taster->id,
        ]))->assertNotFound();
        Sanctum::actingAs($taster);
        $this->get('/api/cupping/sessions/' . $session->id . '/pdf')->assertNotFound();
        $this->get(route('laboratory.cupping-info', $item))->assertOk()->assertDontSee('Imprimir ficha SCA');
        $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'user_' . $taster->id, 'cupping_item_id' => $item->id]))
            ->assertNotFound();
    }

    public function test_individual_form_only_uses_the_selected_cup_and_its_taster(): void
    {
        [$taster, $session] = $this->makeCuppingSession(3);
        $otherTaster = $taster->mainCompany->users()->create([
            'name' => 'Outro provador', 'username' => 'outro-provador', 'profile_id' => $taster->profile_id,
            'password' => bcrypt('test'), 'is_active' => true,
        ]);
        $item = $session->items()->where('position', 2)->firstOrFail();
        $otherItem = $session->items()->where('position', 1)->firstOrFail();
        $evaluation = $item->evaluations()->create(['main_company_id' => $taster->main_company_id, 'user_id' => $taster->id]);
        foreach ([$taster, $otherTaster] as $grader) {
            $otherItem->evaluations()->create(['main_company_id' => $grader->main_company_id, 'user_id' => $grader->id]);
        }

        $this->actingAs($taster)->get(route('laboratory.cupping-info', $item))
            ->assertOk()->assertSee('Imprimir ficha SCA')
            ->assertSee('name="cupping_item_id" value="' . $item->id . '"', false)
            ->assertSee('value="user_' . $taster->id . '"', false)
            ->assertDontSee('value="user_' . $otherTaster->id . '"', false);

        $this->partialMock(ScaProtocolPdf::class, function (MockInterface $mock) use ($taster, $session, $item, $evaluation) {
            $mock->shouldReceive('render')->once()->withArgs(fn ($exportedSession, $name, $evaluations) =>
                $exportedSession->id === $session->id && $exportedSession->items->modelKeys() === [$item->id]
                && $name === $taster->name && $evaluations->modelKeys() === [$evaluation->id]
            )->passthru();
        });

        $response = $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'user_' . $taster->id, 'cupping_item_id' => $item->id]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="Ficha_SCA_Mesa_' . $session->id . '_Lote_2.pdf"');
        $this->assertSame(1, preg_match_all('~/Type /Page\b~', $response->getContent()));
        $this->assertSame(1, preg_match_all('~/Subtype /Image\b~', $response->getContent()));
        $this->assertStringNotContainsString('/SMask', $response->getContent());

        $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'user_' . $otherTaster->id, 'cupping_item_id' => $item->id]))
            ->assertNotFound();
    }

    public function test_visitor_options_and_export_require_an_evaluation_in_the_same_session(): void
    {
        [$taster, $session] = $this->makeCuppingSession(1);
        $visitor = $session->visitors()->create(['name' => 'Provadora visitante', 'cpf' => '12345678900']);
        $withoutEvaluation = $session->visitors()->create(['name' => 'Outro visitante', 'cpf' => '10987654321']);
        $item = $session->items()->firstOrFail();
        $item->evaluations()->create([
            'main_company_id' => $taster->main_company_id,
            'visitor_cpf' => $visitor->cpf,
        ]);

        $this->actingAs($taster)->get(route('laboratory.session-info', $session))
            ->assertOk()->assertSee('value="visitor_' . $visitor->id . '"', false)
            ->assertDontSee('value="visitor_' . $withoutEvaluation->id . '"', false);
        $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'visitor_' . $visitor->id]))->assertOk();
        $this->get(route('laboratory.cupping-info', $item))->assertOk()
            ->assertSee('value="visitor_' . $visitor->id . '"', false)
            ->assertDontSee('value="visitor_' . $withoutEvaluation->id . '"', false);
        $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'visitor_' . $visitor->id, 'cupping_item_id' => $item->id]))
            ->assertOk()->assertHeader('Content-Disposition', 'inline; filename="Ficha_SCA_Mesa_' . $session->id . '_Lote_1.pdf"');
        $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'visitor_' . $withoutEvaluation->id]))->assertNotFound();
        $this->get(route('laboratory.cupping-pdf', [$session, 'target' => 'invalid_' . $visitor->id]))->assertStatus(400);
        $taster->profile->update(['permissions' => []]);
        $this->actingAs($taster->fresh())->get(route('laboratory.cupping-pdf', [$session, 'target' => 'visitor_' . $visitor->id]))
            ->assertForbidden();
    }

    public function test_mobile_submission_records_which_fields_the_taster_actually_sent(): void
    {
        [$taster, $session] = $this->makeCuppingSession(1);
        Sanctum::actingAs($taster);
        $this->postJson('/api/cupping/evaluations', ['evaluations' => [[
            'cupping_item_id' => $session->items()->firstOrFail()->id,
            'acidity' => 7.25,
            'defects_cups' => 0,
        ]]])->assertCreated();

        $evaluation = Cup::firstOrFail();
        $this->assertSame(['acidity', 'defect_cups'], $evaluation->captured_sca_fields);
        $this->assertSame(6.0, $evaluation->fragrance_aroma);
    }

    public function test_web_visitor_can_submit_and_export_a_complete_evaluation(): void
    {
        [$taster, $session] = $this->makeCuppingSession(1);
        $visitor = $session->visitors()->create(['name' => 'Provadora QR', 'cpf' => '12345678900']);
        $payload = array_fill_keys(CuppingProfile::SCORE_FIELDS, 7.75) + [
            'cupping_item_id' => $session->items()->firstOrFail()->id,
            'roast_level' => 0, 'fragrance_dry' => 8, 'fragrance_break' => 9,
            'acidity_intensity' => 7, 'body_level' => 7.5, 'defects_cups' => 2, 'defects_intensity' => 2,
        ];

        $this->withSession(['visitor_id' => $visitor->id])
            ->postJson(route('visitor.submit', $session->uuid), ['evaluations' => [$payload]])->assertOk();
        $payload['fragrance_aroma'] = 8.25;
        $this->postJson(route('visitor.submit', $session->uuid), ['evaluations' => [$payload]])->assertOk();

        $this->assertDatabaseCount('cups', 1);
        $evaluation = Cup::firstOrFail();
        $this->assertSame($visitor->id, (int) $evaluation->cupping_visitor_id);
        $this->assertSame(8.25, $evaluation->fragrance_aroma);
        $this->assertCount(17, $evaluation->captured_sca_fields);

        $this->actingAs($taster)->get(route('laboratory.cupping-pdf', [$session, 'target' => 'visitor_' . $visitor->id]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    private function makeCuppingSession(int $itemCount, array $profileFlags = []): array
    {
        $company = MainCompany::create(['name' => 'Empresa de teste', 'cnpj' => '99999999999999', 'mod_lab' => true]);
        $access = $company->profiles()->create(['name' => 'Laboratório', 'permissions' => ['lab_view' => true]]);
        $taster = $company->users()->create([
            'name' => 'João da Conceição', 'username' => 'provador', 'profile_id' => $access->id,
            'password' => bcrypt('test'), 'is_active' => true,
        ]);
        $protocol = CuppingProfile::create(['name' => 'Protocolo de prova', 'main_company_id' => $company->id] + $profileFlags);
        $session = $taster->cuppingSessions()->create([
            'main_company_id' => $company->id, 'cupping_profile_id' => $protocol->id,
            'title' => 'Mesa de teste', 'session_date' => '2026-11-29',
        ]);
        for ($position = $itemCount; $position >= 1; $position--) {
            $session->items()->create(['main_company_id' => $company->id, 'position' => $position]);
        }

        return [$taster, $session];
    }
}
