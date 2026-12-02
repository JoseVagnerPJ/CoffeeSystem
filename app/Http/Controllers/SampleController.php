<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Sample;
use App\Models\Company;
use App\Models\Producer;
use App\Models\Farm;

class SampleController extends Controller
{
    /**
     * Lista as amostras cadastradas.
     */
    public function index(Request $request)
    {
        $json = $request->wantsJson() || $request->is('api/*');
        $search = $request->query('search');
        $query = Sample::with('origin')->where('is_active', true);
        if (is_string($search) && $search !== '') {
            $term = '%' . $search . '%';
            $query->where(function ($query) use ($term) {
                $query->where('name', 'like', $term)
                    ->orWhere('variety', 'like', $term)
                    ->orWhere('supplier_batch', 'like', $term);
            });
        }
        if ($json) {
            return response()->json($this->formatSamplesForApi($query->latest()->get()));
        }

        $sampleFilters = array_filter($request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'filter_variety' => 'nullable|string|max:255',
            'filter_fermentation' => 'nullable|string|max:255',
            'filter_drying' => 'nullable|string|max:255',
            'filter_sensory' => 'nullable|string|max:255',
            'filter_origin_id' => 'nullable|integer',
            'filter_origin_type' => 'nullable|string|max:255',
        ]), static fn ($value) => $value !== null && $value !== '');
        foreach (['filter_variety' => 'variety', 'filter_fermentation' => 'fermentation', 'filter_sensory' => 'observations'] as $filter => $column) {
            if (isset($sampleFilters[$filter])) {
                $query->where($column, 'like', '%' . $sampleFilters[$filter] . '%');
            }
        }
        if (isset($sampleFilters['filter_drying'])) {
            $query->where('drying_process', $sampleFilters['filter_drying']);
        }
        if (isset($sampleFilters['date_start'])) {
            $query->where('receipt_date', '>=', $sampleFilters['date_start']);
        }
        if (isset($sampleFilters['date_end'])) {
            $query->where('receipt_date', '<=', $sampleFilters['date_end']);
        }
        $filterOriginName = null;
        $originType = $sampleFilters['filter_origin_type'] ?? null;
        $originId = $sampleFilters['filter_origin_id'] ?? null;
        if ($originId && in_array($originType, [Company::class, Farm::class, Producer::class], true)) {
            $query->where('origin_id', $originId)->where('origin_type', $originType);
            $filterOriginName = $originType::whereKey($originId)->value('name');
        }

        $samples = $query->latest()->get();
        return view('registries.samples.index', compact('samples', 'sampleFilters', 'filterOriginName'));
    }

    /**
     * Busca para o autocomplete. Aceita search no navegador e q no app.
     */
    public function search(Request $request)
    {
        $q = $request->get('search') ?? $request->get('q');
        
        if (!is_string($q) || mb_strlen($q = trim($q)) < 2) return response()->json([]);

        $samples = Sample::with('origin') 
            ->where('main_company_id', $request->user()->main_company_id)
            ->where(function($query) use ($q) {
                $query->where('name', 'LIKE', "%{$q}%")
                      ->orWhere('variety', 'LIKE', "%{$q}%")
                      ->orWhere('supplier_batch', 'LIKE', "%{$q}%");
            })
            ->orderByRaw('CASE WHEN name = ? OR LOWER(name) = ? THEN 0 ELSE 1 END', [$q, mb_strtolower($q)])
            ->orderBy('name')->orderBy('id')->limit(10)
            ->get();

        return response()->json($this->formatSamplesForApi($samples));
    }

    /**
     * Função auxiliar para garantir que o JSON entregue ao App seja sempre igual.
     * Mapeia as colunas do banco para as propriedades esperadas pelo SampleModel no Flutter.
     */
    private function formatSamplesForApi($samples) {
        return $samples->map(function($s) {
            return [
                'id'             => $s->id,
                'name'           => $s->name,
                'variety'        => $s->variety,
                'supplier_batch' => $s->supplier_batch,
                'drying_process' => $s->drying_process,
                'fermentation'   => $s->fermentation,
                'humidity'       => $s->humidity,
                'screen'         => $s->screen,
                'altitude'       => $s->altitude,
                'crop'           => $s->crop,
                // O app recebe o nome da origem independentemente do tipo de cadastro vinculado.
                'origin_name'    => $s->origin ? $s->origin->name : __('Não informado')
            ];
        });
    }

    /**
     * Inativa uma amostra (Soft Delete manual).
     */
    public function inactivate($id)
    {
        $sample = Sample::findOrFail($id);
        $sample->is_active = 0;
        $sample->save();

        return redirect()->route('registries.samples.index')->with('success', __('Amostra removida com sucesso!'));
    }

    /**
     * Exibe detalhes de uma amostra específica.
     */
    public function info($id) {
        $sample = Sample::with(['origin', 'sensoryProfileComponents.profile'])->findOrFail($id);
        return view('registries.samples.partials.info', compact('sample'));
    }

    /**
     * Salva uma nova amostra.
     */
    public function store(Request $request) {
        $request->validate([
            'origin_id' => 'required', 
            'origin_type' => 'required', 
            'name' => 'required',
            'receipt_date' => 'required|date'
        ]);

        Sample::create($request->all());

        return redirect()->route('registries.samples.index')->with('success', __('Amostra cadastrada!'));
    }

    /**
     * Busca a origem (Produtor, Fazenda ou Empresa) para o autocomplete.
     */
    public function searchOrigin(Request $request) {
        $q = $request->get('q');
        $results = [];

        $companies = Company::where('is_active', 1)->where('name', 'LIKE', "%{$q}%")->limit(5)->get();
        foreach ($companies as $c) { 
            $results[] = ['id' => $c->id, 'type' => 'App\Models\Company', 'name' => $c->name, 'label' => 'Empresa']; 
        }

        $producers = Producer::where('is_active', 1)->where('name', 'LIKE', "%{$q}%")->limit(5)->get();
        foreach ($producers as $p) { 
            $results[] = ['id' => $p->id, 'type' => 'App\Models\Producer', 'name' => $p->name, 'label' => 'Produtor']; 
        }

        $farms = Farm::where('is_active', 1)->where('name', 'LIKE', "%{$q}%")->limit(5)->get();
        foreach ($farms as $f) { 
            $results[] = ['id' => $f->id, 'type' => 'App\Models\Farm', 'name' => $f->name, 'label' => 'Fazenda']; 
        }

        return response()->json($results);
    }

    /**
     * Exclui permanentemente uma amostra.
     */
    public function destroy($id) {
        Sample::findOrFail($id)->delete();
        return redirect()->route('registries.samples.index')->with('success', __('Amostra excluída permanentemente!'));
    }
}
