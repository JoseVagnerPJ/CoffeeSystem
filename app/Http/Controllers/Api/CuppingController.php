<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cup;
use App\Models\CuppingSession;
use App\Models\CuppingItem;
use App\Models\Sample;
use App\Models\Tag; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Support\OperationalTime;

class CuppingController extends Controller
{
public function index()
{
    return response()->json(
        CuppingSession::withCount('users as users_count')
            ->withCount('items') 
            ->with([
                'profile',
                'items.sample.origin', 
                'items.origin',
                'items.evaluations.user',
                'users' => function($q) {
                    $q->select('users.id', 'users.name')->withPivot('has_finished');
                }
            ])
            ->orderBy('id', 'desc') 
            ->get()
    );
}

public function show($id)
{
    $session = CuppingSession::with([
            'profile',
            'items.sample.origin',
            'items.origin',
            'items.evaluations.user', 
            'items.evaluations.tags'
        ])
        ->withCount([
            'items',
            'users', 
            'users as finished_users_count' => function ($query) {
                $query->where('cupping_session_user.has_finished', true);
            }
        ])
        ->findOrFail($id);
        
    return response()->json($session);
}

public function generatePdf($id, Request $request) {
    $user = $request->user();
    $mesa = CuppingSession::where('main_company_id', $user->main_company_id)->with('mainCompany')->findOrFail($id);
    $evaluations = Cup::where('user_id', $user->id)
        ->whereHas('item', fn($query) => $query->where('cupping_session_id', $mesa->id))
        ->with('item.sample')->get();

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.sca_form', compact('mesa', 'user', 'evaluations'))->setPaper('a4', 'landscape');
    return $pdf->download("Mesa_{$id}.pdf");
}

public function getProfiles(Request $request)
{
    $profiles = \App\Models\CuppingProfile::where('main_company_id', $request->user()->main_company_id)
        ->get(['id', 'name']);

    return response()->json($profiles);
}

    /**
     * Inicia uma nova mesa. Registra o momento exato de início.
     */
    public function startSession(Request $request)
{
    $data = $request->validate([
        'title' => 'required|string|max:255',
        'cupping_profile_id' => 'required|exists:cupping_profiles,id',
        'is_blind' => 'boolean',
        'notes' => 'nullable|string',
        'items' => 'required|array|min:1',
        'items.*.position' => 'required|integer',
        'items.*.is_avulso' => 'required|boolean',
        'items.*.sample_id' => 'nullable|exists:samples,id',
        'items.*.nickname' => 'nullable|string',
        'items.*.variety' => 'nullable|string',
        'items.*.drying_process' => 'nullable|string',
        'items.*.fermentation' => 'nullable|string',
        'items.*.humidity' => 'nullable|string',
        'items.*.screen' => 'nullable|string',
        'items.*.altitude' => 'nullable|string',
        'items.*.crop' => 'nullable|string',
        'items.*.notes' => 'nullable|string',
    ]);

    $session = DB::transaction(function () use ($data, $request) {
        $instant = now();
        $user = $request->user();

        $session = CuppingSession::create([
            'main_company_id'    => $user->main_company_id,
            'cupping_profile_id' => $data['cupping_profile_id'], 
            'title'              => $data['title'],
            'session_date'       => OperationalTime::local($instant)->toDateString(),
            'started_at'         => $instant,
            'created_by'         => $user->id,
            'is_blind'           => $data['is_blind'] ?? false,
            'status'             => 'aberto',
            'notes'              => $data['notes'] ?? null,
        ]);

        // O criador integra a contagem de provadores que precisam concluir a mesa.
        DB::table('cupping_session_user')->insert([
            'cupping_session_id' => $session->id,
            'user_id' => $user->id,
            'has_finished' => false,
            'created_at' => $instant,
            'updated_at' => $instant,
        ]);

        foreach ($data['items'] as $itemData) {
            $session->items()->create([
                'main_company_id' => $user->main_company_id,
                'position'        => $itemData['position'],
                'is_avulso'       => $itemData['is_avulso'],
                'sample_id'       => $itemData['sample_id'] ?? null,
                'nickname'        => $itemData['nickname'] ?? null,
                'variety'         => $itemData['variety'] ?? null,
                'drying_process'  => $itemData['drying_process'] ?? null,
                'fermentation'    => $itemData['fermentation'] ?? null,
                'humidity'        => $itemData['humidity'] ?? null,
                'screen'          => $itemData['screen'] ?? null,
                'altitude'        => $itemData['altitude'] ?? null,
                'crop'            => $itemData['crop'] ?? null,
                'notes'           => $itemData['notes'] ?? null,
            ]);
        }

        return $session;
    });

    return response()->json($session->load('items.sample'), 201);
}

    /**
     * Registra entrada do usuário na mesa.
     */
    public function joinSession(Request $request, $id)
    {
        $session = CuppingSession::findOrFail($id);
        
        if ($session->status === 'aberto') {
            DB::table('cupping_session_user')->updateOrInsert(
                ['cupping_session_id' => $id, 'user_id' => $request->user()->id],
                ['has_finished' => false, 'updated_at' => now()]
            );
        }
        
        return response()->json(['message' => __('Usuário entrou na mesa.')]);
    }

    /**
     * Salva a avaliação e encerra a mesa se todos concluíram.
     */
public function finishEvaluations(Request $request)
{
    try {
        $data = $request->validate([
            'evaluations' => 'required|array',
            'evaluations.*.cupping_item_id' => 'required|exists:cupping_items,id',
            'evaluations.*.fragrance_aroma' => 'nullable|numeric',
            'evaluations.*.flavor'          => 'nullable|numeric',
            'evaluations.*.aftertaste'      => 'nullable|numeric',
            'evaluations.*.acidity'         => 'nullable|numeric',
            'evaluations.*.body'            => 'nullable|numeric',
            'evaluations.*.balance'         => 'nullable|numeric',
            'evaluations.*.uniformity'      => 'nullable|numeric',
            'evaluations.*.clean_cup'       => 'nullable|numeric',
            'evaluations.*.sweetness'       => 'nullable|numeric',
            'evaluations.*.overall'         => 'nullable|numeric',
            'evaluations.*.roast_level'       => 'nullable|integer',
            'evaluations.*.fragrance_dry'     => 'nullable|numeric',
            'evaluations.*.fragrance_break'   => 'nullable|numeric',
            'evaluations.*.acidity_intensity' => 'nullable|numeric',
            'evaluations.*.body_level'        => 'nullable|numeric',
            'evaluations.*.defects_cups'      => 'nullable|integer', 
            'evaluations.*.defects_intensity' => 'nullable|integer', 
            'evaluations.*.observations'      => 'nullable|string',
            'evaluations.*.tags'              => 'nullable|string',
        ]);

        DB::transaction(function () use ($data, $request) {
            $user = $request->user();
            $instant = now();

            foreach ($data['evaluations'] as $eval) {
                // Um reenvio atualiza a avaliação do mesmo provador para o mesmo item.
                $cup = Cup::updateOrCreate(
                    [
                        'cupping_item_id' => $eval['cupping_item_id'],
                        'user_id'         => $user->id,
                    ],
                    [
                        'main_company_id'   => $user->main_company_id,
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
                        'body_level'        => $eval['body_level'] ?? 0, 
                        'acidity_intensity' => (float)($eval['acidity_intensity'] ?? 0),
                        'fragrance_dry'     => (float)($eval['fragrance_dry'] ?? 0),
                        'fragrance_break'   => (float)($eval['fragrance_break'] ?? 0),
                        'defect_cups'       => $eval['defects_cups'] ?? 0,
                        'defect_intensity'  => $eval['defects_intensity'] ?? 0,
                        'observations'      => $eval['observations'] ?? null,
                    ]
                );

                // O app envia nomes separados por vírgulas. Sem tags no envio, os vínculos atuais são preservados.
                if (!empty($eval['tags'])) {
                    $tagNames = array_map('trim', explode(',', $eval['tags']));
                    $tagIds = [];
                    foreach ($tagNames as $name) {
                        $tag = Tag::firstOrCreate(
                            ['name' => $name, 'main_company_id' => $user->main_company_id]
                        );
                        $tagIds[$tag->id] = ['main_company_id' => $user->main_company_id];
                    }
                    $cup->tags()->sync($tagIds);
                }
            }

            // O aplicativo envia uma mesa por vez. O primeiro item identifica a mesa do envio.
            $firstItemId = $data['evaluations'][0]['cupping_item_id'];
            $sessionId = DB::table('cupping_items')->where('id', $firstItemId)->value('cupping_session_id');
            if ($sessionId) {
                DB::table('cupping_session_user')
                    ->where('cupping_session_id', $sessionId)
                    ->where('user_id', $user->id)
                    ->update(['has_finished' => true, 'updated_at' => $instant]);
                
                $total = DB::table('cupping_session_user')->where('cupping_session_id', $sessionId)->count();
                $finished = DB::table('cupping_session_user')->where('cupping_session_id', $sessionId)->where('has_finished', true)->count();
                if ($total > 0 && $total === $finished) {
                    CuppingSession::where('id', $sessionId)->update(['status' => 'finalizado', 'finished_at' => $instant]);
                }
            }
        });

        return response()->json(['message' => __('Sucesso!')], 201);
    } catch (\Exception $e) {
        Log::error("Erro ao finalizar cupping: " . $e->getMessage());
        return response()->json(['error' => $e->getMessage()], 500);
    }
}

    public function closeSession($id)
    {
        $session = CuppingSession::findOrFail($id);
        
        if ($session->main_company_id !== auth()->user()->main_company_id) {
            return response()->json(['message' => __('Não autorizado.')], 403);
        }

        $session->update([
            'status' => 'finalizado',
            'finished_at' => now()
        ]);

        return response()->json(['message' => 'Mesa finalizada com sucesso!']);
    }
}
