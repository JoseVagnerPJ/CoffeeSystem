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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\OperationalTime;
use App\Support\CuppingEvaluationData;
use App\Support\CuppingPdfProtocols;
use App\Support\CuppingLotSample;
use App\Support\SensoryDescriptors;
use App\Models\CuppingProfile;

class CuppingController extends Controller
{
public function index(Request $request)
{
    $sessions = CuppingSession::where('main_company_id', $request->user()->main_company_id)
            ->withCount('users as users_count')
            ->withCount('items') 
            ->with([
                'profile',
                'items.sample.origin', 
                'items.origin',
                'items.evaluations:id,cupping_item_id,user_id',
                'users' => function($q) {
                    $q->select('users.id', 'users.name')->withPivot('has_finished');
                }
            ])
            ->orderBy('id', 'desc') 
            ->get();

    foreach ($sessions as $session) {
        $this->hideBlindSamples($session);
    }

    return response()->json($sessions);
}

public function show(Request $request, $id)
{
    $session = CuppingSession::where('main_company_id', $request->user()->main_company_id)->with([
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
    $this->hideBlindSamples($session);
    if ($session->profile->isSensory() || $session->profile->isQuick()) {
        $session->setAttribute('sensory_catalog', SensoryDescriptors::catalog());
    }
    if ($session->profile->isQuick()) {
        $session->setAttribute('sensory_profile', $this->sensoryProfile($session->main_company_id));
    }
    if ($session->status === 'aberto') {
        $session->setAttribute('own_finished', $session->users()
            ->where('users.id', $request->user()->id)->wherePivot('has_finished', true)->exists());
    } elseif ($session->status === 'finalizado') {
        $session->loadMissing(['items.evaluations.revisions', 'visitors']);
        $session->makeHidden('visitors');
        $session->setAttribute('pdf_protocols', CuppingPdfProtocols::options());
    }
    foreach ($session->items as $item) {
        $item->evaluations->each->append(['report_score', 'classification_summary', 'sca_score', 'sensory_score'])
            ->each->makeHidden('visitor_cpf');
        if ($session->status === 'aberto') {
            $own = $item->evaluations->where('user_id', $request->user()->id)->where('is_invalid', false)->first();
            $item->setAttribute('own_evaluation', $own);
            if ($session->is_blind) {
                $item->setVisible(['id', 'position', 'own_evaluation']);
            }
        } elseif ($session->status === 'finalizado') {
            $item->setAttribute('pdf_targets', (object) CuppingPdfProtocols::targets($session, $item->evaluations));
            $item->setAttribute('pdf_url', route('laboratory.cupping-pdf', $session, false));
        }
    }

    return response()->json($session);
}

private function hideBlindSamples(CuppingSession $session): void
{
    foreach ($session->items as $item) {
        if ($session->is_blind && $session->status === 'aberto') {
            $item->setVisible(['id', 'position']);
        }
        $item->evaluations->each->makeHidden('visitor_cpf');
    }
}

public function getProfiles(Request $request)
{
    $profiles = CuppingProfile::where('main_company_id', $request->user()->main_company_id)
        ->get(['id', 'name', 'preset']);

    return response()->json($profiles);
}

    /**
     * Inicia uma nova mesa. Registra o momento exato de início.
     */
    public function startSession(Request $request)
{
    $companyId = $request->user()->main_company_id;
    $data = $request->validate([
        'title' => 'required|string|max:255',
        'cupping_profile_id' => ['required', 'integer', Rule::exists('cupping_profiles', 'id')->where('main_company_id', $companyId)],
        'is_blind' => 'boolean',
        'notes' => 'nullable|string',
        'items' => 'required|array|min:1|max:50',
        'items.*.position' => 'required|integer|min:1|max:50|distinct',
        'items.*.is_avulso' => 'sometimes|boolean',
        'items.*.sample_id' => ['nullable', 'integer', Rule::exists('samples', 'id')->where('main_company_id', $companyId)],
        'items.*.sample_name' => 'nullable|string|max:255',
        'items.*.nickname' => 'nullable|string|max:255',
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
            $itemData = CuppingLotSample::resolve($itemData, $user->main_company_id);
            $session->items()->create([
                'main_company_id' => $user->main_company_id,
                'position'        => $itemData['position'],
                'is_avulso'       => $itemData['is_avulso'],
                'sample_id'       => $itemData['sample_id'],
                'nickname'        => $itemData['nickname'],
                'variety'         => $itemData['variety'] ?? null,
                'drying_process'  => $itemData['drying_process'] ?? null,
                'fermentation'    => $itemData['fermentation'] ?? null,
                'humidity'        => $itemData['humidity'] ?? null,
                'screen'          => $itemData['screen'] ?? null,
                'altitude'        => $itemData['altitude'] ?? null,
                'crop'            => $itemData['crop'] ?? null,
                'origin_id'       => $itemData['origin_id'] ?? null,
                'origin_type'     => $itemData['origin_type'] ?? null,
                'notes'           => $itemData['notes'] ?? null,
            ]);
        }

        return $session;
    });

    $session->load(['items.sample', 'profile']);
    if ($session->is_blind) {
        $session->items->each->setVisible(['id', 'position']);
    }

    return response()->json($session, 201);
}

    /**
     * Registra entrada do usuário na mesa.
     */
    public function joinSession(Request $request, $id)
    {
        DB::transaction(function () use ($request, $id) {
            $session = CuppingSession::where('main_company_id', $request->user()->main_company_id)
                ->lockForUpdate()->findOrFail($id);
            abort_unless($session->status === 'aberto', 409, __('A mesa já foi finalizada.'));
            $session->users()->syncWithoutDetaching([$request->user()->id]);
        });
        
        return response()->json(['message' => __('Usuário entrou na mesa.')]);
    }

    /**
     * Salva a avaliação e encerra a mesa se todos concluíram.
     */
public function finishEvaluations(Request $request)
{
        $data = $request->validate([
            'evaluations' => 'required|array|min:1|max:50',
            'evaluations.*.cupping_item_id' => 'required|integer|distinct',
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
            'evaluations.*.sca'               => 'required_with:evaluations.*.detailed_protocol|nullable|array',
            'evaluations.*.detailed_protocol'  => 'nullable|in:sca,sensory',
            'evaluations.*.sensory_descriptors' => 'nullable|array',
            'evaluations.*.quick_score'       => 'nullable|numeric',
            'evaluations.*.beverage_classification' => 'nullable|string',
            'evaluations.*.affected_cups'     => 'nullable|integer',
            'evaluations.*.prepared_cups'     => 'nullable|integer',
            'evaluations.*.all_cups_affected' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $itemIds = array_column($data['evaluations'], 'cupping_item_id');
        DB::transaction(function () use ($data, $user, $itemIds, $request) {
            $items = CuppingItem::where('main_company_id', $user->main_company_id)
                ->whereKey($itemIds)->get(['id', 'cupping_session_id']);
            $sessionIds = $items->pluck('cupping_session_id')->unique();
            if ($items->count() !== count($itemIds) || $sessionIds->count() !== 1) {
                throw ValidationException::withMessages(['evaluations' => __('Envie apenas lotes da mesma mesa da sua empresa.')]);
            }
            $session = CuppingSession::where('main_company_id', $user->main_company_id)
                ->lockForUpdate()->findOrFail($sessionIds->first());
            $participants = DB::table('cupping_session_user')->where('cupping_session_id', $session->id);
            $participation = (clone $participants)->where('user_id', $user->id);
            $profile = $session->profile;

            if ($session->status !== 'aberto') {
                // A rede pode cair após o servidor confirmar. Um reenvio idêntico não duplica nem altera as notas.
                $alreadySubmitted = $participation->where('has_finished', true)->exists()
                    && Cup::where('user_id', $user->id)->where('main_company_id', $user->main_company_id)
                        ->whereIn('cupping_item_id', $itemIds)->count() === count($itemIds);
                abort_unless($alreadySubmitted && !$request->boolean('editing_existing'), 409, __('A mesa já foi finalizada.'));
                return;
            }

            $instant = now();
            $sensoryProfile = $profile->isQuick() && in_array(CuppingProfile::SENSORY, array_column($data['evaluations'], 'detailed_protocol'), true)
                ? $this->sensoryProfile($session->main_company_id) : null;

            foreach ($data['evaluations'] as $eval) {
                $modeData = [];
                if ($profile->isQuick()) {
                    $modeData = CuppingEvaluationData::quick($eval) + $this->quickDetails($eval, $sensoryProfile);
                } elseif ($profile->preset === CuppingProfile::SCA) {
                    $modeData += CuppingEvaluationData::sca($eval['sca'] ?? []);
                } elseif ($profile->isSensory()) {
                    $modeData += CuppingEvaluationData::sca($eval['sca'] ?? [], $profile);
                    $modeData['sensory_descriptors'] = SensoryDescriptors::validate($eval['sensory_descriptors'] ?? []);
                } elseif (isset($eval['sca'])) {
                    $modeData += CuppingEvaluationData::sca($eval['sca'], $profile);
                }
                // Um reenvio atualiza a avaliação do mesmo provador para o mesmo item.
                $cup = Cup::updateOrCreate(
                    [
                        'cupping_item_id' => $eval['cupping_item_id'],
                        'user_id'         => $user->id,
                        'main_company_id' => $user->main_company_id,
                    ],
                    $modeData + ($profile->isQuick() ? [] : [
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
                        'captured_sca_fields' => Cup::capturedScaFields($eval),
                    ]) + ['observations' => $eval['observations'] ?? null]
                );

                if (array_key_exists('tags', $eval)) {
                    $this->syncTags($cup, $eval['tags']);
                }
            }

            $participation->update(['has_finished' => true, 'updated_at' => $instant]);
            if ($participants->exists() && !$participants->where('has_finished', false)->exists()) {
                $session->update(['status' => 'finalizado', 'finished_at' => $instant]);
            }
        });

        return response()->json(['message' => __('Sucesso!')], 201);
}

    public function saveCupSca(Request $request, $id)
    {
        $data = $request->validate(['sca' => 'required|array']);
        return $this->reviseEvaluation($request, $id, $data, true);
    }

    public function editEvaluation(Request $request, $id)
    {
        $data = $request->validate([
            'sca' => 'required_with:detailed_protocol|nullable|array',
            'detailed_protocol' => 'nullable|in:sca,sensory',
            'quick' => 'nullable|array',
            'sensory_descriptors' => 'nullable|array',
            'observations' => 'nullable|string',
            'tags' => 'nullable|string',
        ]);
        return $this->reviseEvaluation($request, $id, $data);
    }

    private function reviseEvaluation(Request $request, $id, array $data, bool $scaOnly = false)
    {
        $user = $request->user();
        DB::transaction(function () use ($id, $user, $data, $scaOnly) {
            $owned = Cup::where('main_company_id', $user->main_company_id)
                ->where('user_id', $user->id)->where('is_invalid', false);
            $sessionId = (clone $owned)->findOrFail($id)->item->cupping_session_id;
            $session = CuppingSession::where('main_company_id', $user->main_company_id)
                ->lockForUpdate()->findOrFail($sessionId);
            abort_unless($session->status === 'finalizado', 409, __('Edite a prova pela mesa enquanto ela estiver aberta.'));

            $cup = $owned->lockForUpdate()->findOrFail($id);
            $profile = $session->profile;
            abort_if($scaOnly && !$profile->isQuick(), 404);

            $changes = [];
            if ($profile->isQuick() && !$scaOnly) {
                $changes = CuppingEvaluationData::quick($data['quick'] ?? []);
            }
            if ($profile->isQuick()) {
                $sensoryProfile = ($data['detailed_protocol'] ?? null) === CuppingProfile::SENSORY
                    ? $this->sensoryProfile($session->main_company_id) : null;
                $changes += $this->quickDetails($data, $sensoryProfile);
            } else {
                $changes += CuppingEvaluationData::sca(
                    $data['sca'] ?? [],
                    $profile->preset === CuppingProfile::SCA ? null : $profile
                );
            }
            if (array_key_exists('observations', $data)) {
                $changes['observations'] = $data['observations'];
            }
            if ($profile->isSensory() && array_key_exists('sensory_descriptors', $data)) {
                $changes['sensory_descriptors'] = SensoryDescriptors::validate($data['sensory_descriptors'] ?? []);
            }

            $previousScores = $cup->scoreSnapshot();
            $previousAt = $cup->updated_at ?? $cup->created_at;
            $cup->fill($changes);
            $tagsChanged = array_key_exists('tags', $data) && $this->syncTags($cup, $data['tags']);
            if ($cup->isDirty() || $tagsChanged) {
                $instant = now();
                $cup->updated_at = $instant;
                $cup->save();
                $cup->revisions()->create([
                    'previous_scores' => $previousScores,
                    'current_scores' => $cup->scoreSnapshot(),
                    'previous_at' => $previousAt,
                    'edited_at' => $instant,
                ]);
            }
        });

        return response()->noContent();
    }

    private function sensoryProfile(int $companyId): ?CuppingProfile
    {
        return CuppingProfile::where('main_company_id', $companyId)
            ->where('preset', CuppingProfile::SENSORY)->first();
    }

    private function quickDetails(array $data, ?CuppingProfile $sensoryProfile): array
    {
        if (!array_key_exists('sca', $data)) {
            return [];
        }
        if ($data['sca'] === null) {
            return ['captured_sca_fields' => [], 'sensory_descriptors' => null];
        }
        $sensory = ($data['detailed_protocol'] ?? null) === CuppingProfile::SENSORY;
        if ($sensory && !$sensoryProfile) {
            throw ValidationException::withMessages(['detailed_protocol' => __('O perfil de Avaliação Sensorial não está disponível.')]);
        }

        // Uma lista vazia identifica o protocolo sensorial mesmo quando nenhum descritor foi registrado.
        return CuppingEvaluationData::sca($data['sca'], $sensory ? $sensoryProfile : null) + [
            'sensory_descriptors' => $sensory ? SensoryDescriptors::validate($data['sensory_descriptors'] ?? []) : null,
        ] + ($sensory ? array_fill_keys(CuppingProfile::SCORE_FIELDS, 10) : []);
    }

    private function syncTags(Cup $cup, ?string $tags): bool
    {
        $names = array_unique(array_filter(array_map('trim', explode(',', $tags ?? '')), 'strlen'));
        $links = [];
        foreach ($names as $name) {
            $tag = Tag::firstOrCreate(['name' => $name, 'main_company_id' => $cup->main_company_id]);
            $links[$tag->id] = ['main_company_id' => $cup->main_company_id];
        }
        $currentIds = $cup->tags()->orderBy('tags.id')->pluck('tags.id')->map(fn ($id) => (int) $id)->all();
        $newIds = array_keys($links);
        sort($newIds);
        if ($currentIds === $newIds) {
            return false;
        }
        $cup->tags()->sync($links);
        return true;
    }

    public function closeSession($id)
    {
        DB::transaction(function () use ($id) {
            $session = CuppingSession::lockForUpdate()->findOrFail($id);
            abort_unless($session->main_company_id === auth()->user()->main_company_id, 403, __('Não autorizado.'));
            if ($session->status !== 'finalizado') {
                $session->update(['status' => 'finalizado', 'finished_at' => now()]);
            }
        });

        return response()->json(['message' => 'Mesa finalizada com sucesso!']);
    }
}
