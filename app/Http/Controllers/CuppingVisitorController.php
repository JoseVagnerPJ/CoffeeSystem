<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CuppingSession;
use App\Models\CuppingVisitor;
use App\Models\CuppingItem;
use App\Models\Cup;
use App\Models\Tag;
use App\Support\WorkModule;
use App\Support\CuppingEvaluationData;
use App\Support\SensoryDescriptors;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class CuppingVisitorController extends Controller
{
    /**
     * Tela de boas-vindas: Solicita Nome e CPF.
     */
    public function landing($uuid)
    {
        $session = $this->activeLaboratorySession($uuid);

        if ($session->status === 'finalizado') {
            return view('visitor.closed', compact('session'));
        }

        return view('visitor.landing', compact('session'));
    }

    /**
     * Registra o visitante na sessão e o identifica via Session do navegador.
     */
    public function join(Request $request, $uuid)
    {
        $session = $this->activeLaboratorySession($uuid);
        if ($session->profile->isQuick()) {
            return redirect()->route('visitor.landing', $uuid);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'cpf' => 'required|string|min:11',
        ]);

        // O CPF identifica um visitante dentro da mesa, permitindo retomar a mesma inscrição.
        $visitor = CuppingVisitor::firstOrCreate(
            [
                'cupping_session_id' => $session->id,
                'cpf' => preg_replace('/[^0-9]/', '', $request->cpf)
            ],
            ['name' => $request->name]
        );

        Session::put('visitor_id', $visitor->id);
        Session::put('visitor_name', $visitor->name);
        Session::put('visitor_cpf', $visitor->cpf);

        return redirect()->route('visitor.evaluation', $uuid);
    }

    /**
     * Exibe a interface de prova (O clone do App Flutter).
     */
    public function evaluation($uuid)
    {
        $session = $this->activeLaboratorySession($uuid)->load(['items.sample.origin', 'profile']);

        if ($session->status === 'finalizado' || $session->profile->isQuick()
            || !$session->visitors()->whereKey(Session::get('visitor_id'))->exists()) {
            return redirect()->route('visitor.landing', $uuid);
        }

        return view('visitor.evaluation', compact('session'));
    }

    /**
     * Processa o envio das notas (SCA).
     */
    public function submit(Request $request, $uuid)
    {
        $session = $this->activeLaboratorySession($uuid);
        abort_if($session->profile->isQuick(), 403);
        $visitor = $session->visitors()->find(Session::get('visitor_id'));

        if (!$visitor || $session->status === 'finalizado') {
            return response()->json(['error' => __('Sessão expirada')], 403);
        }

        $request->validate([
            'evaluations' => 'required|array',
            'evaluations.*.cupping_item_id' => ['required', 'integer', 'distinct',
                Rule::exists('cupping_items', 'id')->where('cupping_session_id', $session->id),
            ],
            'evaluations.*.sensory_descriptors' => 'nullable|array',
        ]);

        $sensoryData = [];
        if ($session->profile->isSensory()) {
            foreach ($request->evaluations as $eval) {
                if ((int) ($eval['defects_cups'] ?? 0) === 0) {
                    $eval['defects_intensity'] = 0;
                }
                $sensoryData[$eval['cupping_item_id']] = CuppingEvaluationData::sca($eval, $session->profile) + [
                    'sensory_descriptors' => SensoryDescriptors::validate($eval['sensory_descriptors'] ?? []),
                ];
            }
        }
        try {
            DB::transaction(function () use ($request, $session, $visitor, $sensoryData) {
                $session->visitors()->lockForUpdate()->findOrFail($visitor->id);
                foreach ($request->evaluations as $eval) {
                    $cup = Cup::where('main_company_id', $session->main_company_id)->forVisitor($visitor)
                        ->orderByDesc('cupping_visitor_id')->updateOrCreate(
                        ['cupping_item_id' => $eval['cupping_item_id']],
                        ($sensoryData[$eval['cupping_item_id']] ?? []) + [
                            'main_company_id'   => $session->main_company_id,
                            'cupping_visitor_id' => $visitor->id,
                            'visitor_name'      => $visitor->name,
                            'visitor_cpf'       => $visitor->cpf,
                            
                            'fragrance_aroma'   => $eval['fragrance_aroma'] ?? 6,
                            'flavor'            => $eval['flavor'] ?? 6,
                            'aftertaste'        => $eval['aftertaste'] ?? 6,
                            'acidity'           => $eval['acidity'] ?? 6,
                            'body'              => $eval['body'] ?? 6,
                            'balance'           => $eval['balance'] ?? 6,
                            'uniformity'        => $eval['uniformity'] ?? 10,
                            'clean_cup'         => $eval['clean_cup'] ?? 10,
                            'sweetness'         => $eval['sweetness'] ?? 10,
                            'overall'           => $eval['overall'] ?? 6,
                            
                            'roast_level'       => $eval['roast_level'] ?? 1,
                            'fragrance_dry'     => $eval['fragrance_dry'] ?? 0,
                            'fragrance_break'   => $eval['fragrance_break'] ?? 0,
                            'acidity_intensity' => $eval['acidity_intensity'] ?? 0,
                            'body_level'        => $eval['body_level'] ?? 0,
                            
                            'defect_cups'       => $eval['defects_cups'] ?? 0,
                            'defect_intensity'  => $eval['defects_intensity'] ?? 0,
                            'captured_sca_fields' => Cup::capturedScaFields($eval),
                            
                            'observations'      => $eval['observations'] ?? null,
                        ]
                    );

                    if (!empty($eval['tags'])) {
                        $tagNames = array_map('trim', explode(',', $eval['tags']));
                        $tagIds = [];
                        foreach ($tagNames as $name) {
                            $tag = Tag::firstOrCreate(
                                ['name' => $name, 'main_company_id' => $session->main_company_id]
                            );
                            $tagIds[$tag->id] = ['main_company_id' => $session->main_company_id];
                        }
                        $cup->tags()->sync($tagIds);
                    }
                }
            });

            return response()->json(['success' => true]);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Tela de sucesso após finalizar a prova.
     */
    public function success($uuid)
    {
        $this->activeLaboratorySession($uuid);
        Session::forget(['visitor_id', 'visitor_name', 'visitor_cpf']);
        return view('visitor.success');
    }

    private function activeLaboratorySession(string $uuid): CuppingSession
    {
        $session = CuppingSession::with('mainCompany')->where('uuid', $uuid)->firstOrFail();
        abort_unless(WorkModule::isEnabled($session->mainCompany, WorkModule::LABORATORY), 403);

        return $session;
    }
}
