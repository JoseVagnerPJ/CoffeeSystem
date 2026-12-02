<?php

namespace App\Http\Controllers;

use App\Models\CuppingSession;
use App\Models\CuppingItem;
use App\Models\CuppingProfile;
use App\Models\Cup;
use App\Models\Visitor;
use App\Models\Sample; 
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Support\OperationalTime;
use App\Support\ScaProtocolPdf;
use App\Support\CuppingPdfProtocols;
use App\Support\CuppingLotSample;
use Illuminate\Validation\Rule;

class LaboratoryController extends Controller
{
    public function index(Request $request)
    {
        $companyId = Auth::user()->main_company_id;
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'title' => 'nullable|string|max:255',
            'cup_nickname' => 'nullable|string|max:255',
            'status' => 'nullable|in:aberto,finalizado',
            'cupping_profile_id' => 'nullable|integer',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
            'min_participants' => 'nullable|integer|min:0',
            'min_score' => 'nullable|numeric|between:0,100',
            'max_score' => 'nullable|numeric|between:0,100',
        ]);
        $labSearch = $filters['search'] ?? '';
        unset($filters['search']);
        $labFilters = array_filter($filters, static fn ($value) => $value !== null && $value !== '');

        $scoreColumns = array_merge(['cupping_item_id', 'is_invalid', 'final_score', 'defects',
            'quick_score', 'beverage_classification', 'affected_cups', 'prepared_cups'], array_values(CuppingProfile::SCORE_FIELDS));
        $query = CuppingSession::query()
            ->with([
                'items:id,cupping_session_id,sample_id,position,nickname,is_avulso',
                'items.sample:id,name',
                'items.evaluations' => fn ($query) => $query->select($scoreColumns)->withExists('revisions'),
                'profile',
            ])
            ->withCount([
                'items', 
                'users', 
                'evaluations as participants_count' => function ($query) {
                    $query->select(DB::raw('count(distinct(user_id))'));
                }
            ]);

        if ($request->filled('title')) {
            $query->where('title', 'LIKE', "%{$request->title}%");
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date')) {
            $query->whereRaw('COALESCE(started_at, created_at) >= ?', [OperationalTime::day($request->start_date)->utc()]);
        }
        if ($request->filled('end_date')) {
            $query->whereRaw('COALESCE(started_at, created_at) < ?', [OperationalTime::day($request->end_date)->addDay()->utc()]);
        }
        if ($request->filled('cupping_profile_id')) {
            $query->where('cupping_profile_id', $request->cupping_profile_id);
        }
        if ($request->filled('cup_nickname')) {
            $query->whereHas('items', function ($q) use ($request) {
                $q->where('nickname', 'LIKE', "%{$request->cup_nickname}%");
            });
        }

        // O formulário sugere o perfil mais usado nas mesas da unidade.
        $profiles = CuppingProfile::where('main_company_id', $companyId)
            ->withCount(['sessions' => function($q) use ($companyId) {
                $q->where('main_company_id', $companyId);
            }])
            ->orderBy('sessions_count', 'desc')
            ->get();

        $defaultProfileId = $profiles->first()?->id;

        $sessions = $query->latest()->get();
        if (isset($labFilters['min_participants'])) {
            $sessions = $sessions->filter(function ($session) use ($labFilters) {
                $participants = $session->status === 'aberto' ? $session->users_count : $session->participants_count;

                return $participants >= $labFilters['min_participants'];
            });
        }
        if (isset($labFilters['min_score']) || isset($labFilters['max_score'])) {
            $sessions = $sessions->filter(function ($session) use ($labFilters) {
                $score = $session->items->flatMap(fn ($item) => $item->evaluations)->avg('report_score');

                return $score !== null
                    && $score >= ($labFilters['min_score'] ?? 0)
                    && $score <= ($labFilters['max_score'] ?? 100);
            });
        }
        
        $totalSessions = $sessions->count();
        $totalCups = $sessions->sum('items_count');
        
        $maxScore = Cup::where('main_company_id', $companyId)
            ->where('is_invalid', false)
            ->whereDoesntHave('item.session.profile', fn ($profile) => $profile->where('preset', CuppingProfile::SENSORY))
            ->max('final_score') ?? 0;

        $filter = $request->get('chart_filter', 'M');
        if (!in_array($filter, ['D', 'S', 'M'], true)) {
            $filter = 'M';
        }
        $stats = $this->activityStats($companyId, $filter);

        return view('laboratory.index', compact(
            'sessions', 'totalSessions', 'totalCups',
            'maxScore', 'stats', 'filter', 'profiles', 'defaultProfileId', 'labFilters', 'labSearch'
        ));
    }

    private function activityStats(int $companyId, string $filter): array
    {
        $now = OperationalTime::now();
        $hourly = $filter === 'D';
        $points = $hourly ? 24 : ($filter === 'S' ? 7 : 30);
        $anchor = $hourly ? $now->startOfHour()->utc() : $now->startOfDay();
        $first = $hourly ? $anchor->subHours($points - 1) : $anchor->subDays($points - 1);
        $end = $hourly ? $anchor->addHour() : $anchor->addDay();
        $stats = [];
        for ($i = 0; $i < $points; $i++) {
            $start = $hourly ? $first->addHours($i) : $first->addDays($i);
            $bucket = $hourly ? $i : $start->toDateString();
            $stats[$bucket] = [
                'label' => OperationalTime::local($start)->format($hourly ? 'H:00' : __('d/m')),
                'sessions_count' => 0,
                'cups_count' => 0,
            ];
        }

        $sessions = CuppingSession::where('main_company_id', $companyId)
            ->select('id', 'created_at')->withCount('items')
            ->where('created_at', '>=', $first->utc())
            ->where('created_at', '<', $end->utc())
            ->cursor();
        foreach ($sessions as $session) {
            $bucket = $hourly
                ? intdiv($session->created_at->timestamp - $first->timestamp, 3600)
                : OperationalTime::local($session->created_at)->toDateString();
            $stats[$bucket]['sessions_count']++;
            $stats[$bucket]['cups_count'] += $session->items_count;
        }

        return array_values($stats);
    }

    public function searchSamples(Request $request)
    {
        $search = $request->get('search');
        $samples = Sample::with('origin')
            ->where('is_active', 1)
            ->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('variety', 'LIKE', "%{$search}%")
                  ->orWhere('supplier_batch', 'LIKE', "%{$search}%")
                  ->orWhere('id', 'LIKE', "%{$search}%");
            })
            ->limit(10)
            ->get();

        $data = $samples->map(function($s) {
            return [
                'id' => $s->id,
                'name' => $s->name,
                'variety' => $s->variety,
                'supplier_batch' => $s->supplier_batch,
                'drying_process' => $s->drying_process,
                'fermentation' => $s->fermentation,
                'humidity' => $s->humidity,
                'screen' => $s->screen,
                'altitude' => $s->altitude,
                'crop' => $s->crop,
                'origin_name' => $s->origin ? $s->origin->name : __('Não informado')
            ];
        });

        return response()->json($data);
    }

    public function store(Request $request)
    {
        $companyId = $request->user()->main_company_id;
        $request->validate([
            'title' => 'required|string|max:255',
            'cupping_profile_id' => ['required', 'integer', Rule::exists('cupping_profiles', 'id')
                ->where('main_company_id', $companyId)],
            'items' => 'required|array|min:1|max:50',
            'items.*.position' => 'required|integer|min:1|max:50|distinct',
            'items.*.nickname' => 'nullable|string|max:255',
            'items.*.sample_name' => 'nullable|string|max:255',
            'items.*.sample_id' => ['nullable', 'integer', Rule::exists('samples', 'id')->where('main_company_id', $companyId)],
        ]);

        try {
            DB::transaction(function () use ($request, $companyId) {

                $session = CuppingSession::create([
                    'main_company_id'    => $companyId,
                    'cupping_profile_id' => $request->cupping_profile_id,
                    'title'              => $request->title,
                    'session_date'       => OperationalTime::now()->toDateString(),
                    'created_by'         => Auth::id(), 
                    'status'             => 'aberto',
                    'is_blind'           => $request->has('is_blind'),
                    'started_at'         => now(),
                ]);

                foreach ($request->items as $itemData) {
                    $itemData = CuppingLotSample::resolve($itemData, $companyId);
                    $cupNotes = !empty($itemData['notes']) ? $itemData['notes'] : ($itemData['pre_roast_obs'] ?? null);

                    $session->items()->create([
                        'main_company_id' => $companyId,
                        'position'       => $itemData['position'],
                        'is_avulso'      => $itemData['is_avulso'],
                        'sample_id'      => $itemData['sample_id'],
                        'nickname'       => $itemData['nickname'],
                        'variety'        => $itemData['variety'] ?? null,
                        'drying_process' => $itemData['drying_process'] ?? null,
                        'fermentation'   => $itemData['fermentation'] ?? null,
                        'humidity'       => $itemData['humidity'] ?? null,
                        'screen'         => $itemData['screen'] ?? null,
                        'lot_id'         => $itemData['lot_id'] ?? null,
                        'altitude'       => $itemData['altitude'] ?? null,
                        'crop'           => $itemData['crop'] ?? null,
                        'origin_id'      => $itemData['origin_id'] ?? null,
                        'origin_type'    => $itemData['origin_type'] ?? null,
                        'notes'          => !empty($cupNotes) ? trim($cupNotes) : null,
                    ]);
                }
            });

            return redirect()->route('laboratorio')->with('success', __('Mesa iniciada com sucesso!'));
        } catch (\Exception $e) {
            return back()->with('error', __('Erro ao criar mesa:') . ' ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $session = CuppingSession::findOrFail($id);
            foreach ($session->items as $item) {
                $item->evaluations()->delete();
                $item->delete();
            }
            $session->delete();
        });
        return back()->with('success', __('Mesa removida com sucesso.'));
    }

    public function getTechInfo($index) 
    { 
        return view('laboratory.partials.modal_cup_tech_info', compact('index')); 
    }

    public function getSessionInfo($id) 
    { 
        $session = CuppingSession::with(['items.sample', 'evaluations.user', 'profile', 'visitors'])->findOrFail($id); 
        return view('laboratory.partials.modal_cupping_session_info', compact('session')); 
    }

    public function getCuppingInfo($id) 
    { 
        $item = CuppingItem::with(['sample', 'evaluations.user', 'evaluations.tags', 'session.profile', 'session.visitors'])->findOrFail($id);
        if ($item->session->status === 'finalizado') {
            $item->loadMissing('evaluations.revisions');
        }
        
        $isMasked = $item->session->is_blind && 
                    $item->session->status !== 'finalizado' && 
                    Auth::id() !== $item->session->created_by;

        return view('laboratory.partials.modal_cupping_info', compact('item', 'isMasked')); 
    }

    public function generatePdf(Request $request, ScaProtocolPdf $protocolPdf, $id)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('lab_view') || $user->hasPermission('lab_full'), 403);
        $protocol = $request->query('protocol', CuppingPdfProtocols::DEFAULT);
        abort_unless($protocol === CuppingPdfProtocols::DEFAULT, 400, __('Selecione um protocolo de exportação válido.'));
        $target = $request->query('target');
        abort_unless(is_string($target) && preg_match('/^(user|visitor)_([1-9][0-9]*)$/D', $target, $matches),
            400, __('Provador não selecionado.'));
        [, $type, $evaluatorId] = $matches;

        $mesa = CuppingSession::where('main_company_id', $user->main_company_id)
            ->with(['profile', 'mainCompany'])->findOrFail($id);
        $profile = $mesa->profile;
        $query = Cup::where('main_company_id', $mesa->main_company_id)
            ->whereHas('item', fn ($items) => $items->where('cupping_session_id', $mesa->id)
                ->where('main_company_id', $mesa->main_company_id));
        $cupItemId = $request->query('cupping_item_id');
        abort_if($profile->isQuick() && !$request->query->has('cupping_item_id'), 404);
        if ($request->query->has('cupping_item_id')) {
            abort_unless(is_string($cupItemId) && preg_match('/^[1-9][0-9]*$/D', $cupItemId), 400, __('Lote inválido.'));
            $query->where('cupping_item_id', $cupItemId);
        }

        if ($type === 'user') {
            $evaluator = User::where('main_company_id', $mesa->main_company_id)->findOrFail($evaluatorId);
            $query->where('user_id', $evaluatorId);
        } else {
            $evaluator = $mesa->visitors()->findOrFail($evaluatorId);
            $query->forVisitor($evaluator);
        }

        $evaluations = $query->with(['item.sample', 'tags'])->orderBy('id')->get()
            ->filter(fn (Cup $cup) => $cup->canExportSca($profile));
        abort_if($evaluations->isEmpty(), 404, __('Nenhum lote avaliado no Protocolo SCA Completo por este provador.'));

        $filename = 'Ficha_SCA_Mesa_' . $mesa->id;
        if ($cupItemId === null) {
            $mesa->load(['items' => fn ($items) => $items->whereKey($evaluations->pluck('cupping_item_id')->unique()->all())
                ->orderBy('position')->orderBy('id')]);
        } else {
            $evaluations = $evaluations->slice(-1);
            $item = $evaluations->first()->item;
            $mesa->setRelation('items', $item->newCollection([$item]));
            $filename .= '_Lote_' . $item->position;
        }

        return response($protocolPdf->render($mesa, $evaluator->name, $evaluations), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function generateOwnPdf(Request $request, ScaProtocolPdf $protocolPdf, $id)
    {
        $request->query->set('target', 'user_' . $request->user()->id);
        $response = $this->generatePdf($request, $protocolPdf, $id);
        $response->headers->set('Content-Disposition', 'attachment; filename="Mesa_' . (int) $id . '.pdf"');

        return $response;
    }
}
