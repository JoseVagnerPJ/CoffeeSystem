<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GreenCoffeeLot;
use App\Models\CuppingSession;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use App\Support\OperationalTime;
use App\Support\WorkModule;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $module = WorkModule::current($request);
        if ($module !== WorkModule::ROASTING) {
            return view('modules.empty', ['module' => WorkModule::OPTIONS[$module]]);
        }

        $user = Auth::user();
        
        $estoquePorPerfil = GreenCoffeeLot::without(['attachments', 'locations'])
            ->select('sensory_profile_id')
            ->selectRaw('SUM(total_weight) as total_kg')
            ->selectRaw('SUM(CASE WHEN total_weight > 0 THEN quantity_bags ELSE 0 END) as total_sacas')
            ->groupBy('sensory_profile_id')
            ->orderBy('sensory_profile_id')
            ->get();

        // Variáveis vazias para o primeiro carregamento (o AJAX preencherá os gráficos)
        $ultimosRecebimentos = collect();
        $mesasData = collect();
        $xicarasData = collect();
        $periodo = 'S'; 

        return view('dashboard.index', compact('user', 'estoquePorPerfil', 'ultimosRecebimentos', 'mesasData', 'xicarasData', 'periodo'));
    }

    public function selectModule(Request $request, string $module): RedirectResponse
    {
        abort_unless(isset(WorkModule::OPTIONS[$module]), 404);
        WorkModule::activate($request, $module);

        return redirect()->route('inicio');
    }

    public function getMovimentacaoData(Request $request) 
    {
        $tipo = $request->get('tipo', 'entrada');
        $perfilId = $request->get('perfil_id');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $rangeType = $request->get('range_type');

        $query = ($tipo == 'entrada') ? GreenCoffeeLot::query() : StockMovement::where('type', 'out');

        if ($perfilId) {
            if ($tipo == 'entrada') {
                $query->where('sensory_profile_id', $perfilId);
            } else {
                $query->whereHas('lote', function($q) use ($perfilId) {
                    $q->where('sensory_profile_id', $perfilId);
                });
            }
        }

        $this->filterDays($query, $startDate, $endDate);
        $weightColumn = $tipo === 'entrada' ? 'total_weight' : 'weight';
        $movements = $query->select('created_at', $weightColumn)->orderBy('created_at')->cursor();

        if ($rangeType === 'all') {
            $dados = $movements->map(fn($item) => [
                'peso' => $item->$weightColumn,
                'data' => OperationalTime::local($item->created_at)->format(__('d/m/y') . ' - H:i:s'),
            ])->all();
        } else {
            $days = [];
            foreach ($movements as $item) {
                $day = OperationalTime::local($item->created_at)->toDateString();
                $days[$day] = ($days[$day] ?? 0) + $item->$weightColumn;
            }
            $dados = collect($days)->map(fn($weight, $day) => ['data' => $day, 'peso' => $weight])->values();
        }

        return response()->json([
            'dados' => $dados,
            'titulo' => ($tipo == 'entrada') ? __('RECEBIMENTOS') : __('SAÍDAS (TORRA)'),
            'label' => "kg"
        ]);
    }

    public function getLaboratorioData(Request $request)
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $rangeType = $request->get('range_type');

        $query = CuppingSession::query();

        $this->filterDays($query, $startDate, $endDate);
        $sessions = $query->select('id', 'created_at')->withCount('items')->orderBy('created_at')->cursor();

        if ($rangeType === 'all') {
            $dados = $sessions->map(fn($s) => [
                'tempo' => OperationalTime::local($s->created_at)->format(__('d/m/y') . ' - H:i:s'),
                'total_mesas' => 1,
                'total_xicaras' => $s->items_count
            ])->all();
        } else {
            $days = [];
            foreach ($sessions as $session) {
                $day = OperationalTime::local($session->created_at)->toDateString();
                $days[$day] ??= ['tempo' => $day, 'total_mesas' => 0, 'total_xicaras' => 0];
                $days[$day]['total_mesas']++;
                $days[$day]['total_xicaras'] += $session->items_count;
            }
            $dados = array_values($days);
        }

        return response()->json(['raw_data' => $dados]);
    }

    private function filterDays($query, ?string $startDate, ?string $endDate): void
    {
        if ($startDate && $endDate) {
            $query->where('created_at', '>=', OperationalTime::day($startDate)->utc())
                ->where('created_at', '<', OperationalTime::day($endDate)->addDay()->utc());
        }
    }

    public function cadastros() { return view('registries.index'); }
    public function laboratorio() { return view('laboratory.index'); }
    public function torrefacao() { return view('roasting.index'); }
}
