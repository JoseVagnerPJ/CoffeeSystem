<?php

namespace App\Http\Controllers;

use App\Models\FarmUnit;
use App\Models\FarmPlot;
use App\Support\WorkModule;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FarmUnitController extends Controller
{
    public function showModuleFarm(Request $request, int $farmId)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('farm_full') || $user->hasPermission('farm_view'), 403);
        $farm = $user->mainCompany->farmUnits()->withSum('plots as productive_area_ha', 'productive_area_ha')->findOrFail($farmId);
        WorkModule::activate($request, WorkModule::FARMS);

        return view('modules.farms.show', [
            'farm' => $farm,
            'farms' => collect([$farm]),
            'plots' => $farm->plots()->orderBy('name')->get(),
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $canCreate = $user->hasPermission('farm_full');
        abort_unless($canCreate || $user->hasPermission('farm_view'), 403);

        $tab = $request->query('tab') === 'plots' || session('errors')?->plot->any() ? 'plots' : 'farms';
        $farms = $user->mainCompany->farmUnits()->withSum('plots as productive_area_ha', 'productive_area_ha')->orderBy('name')->get();
        $plots = $tab === 'plots'
            ? FarmPlot::whereIn('farm_unit_id', $farms->modelKeys())->orderBy('name')->get()
            : collect();

        return view('registries.farm-units.index', compact('farms', 'plots', 'tab', 'canCreate'));
    }

    public function store(Request $request, ?int $farmId = null)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('farm_full'), 403);

        $units = $user->mainCompany->farmUnits();
        $existing = $farmId === null ? null : (clone $units)->findOrFail($farmId);
        $uniqueName = Rule::unique('farm_units')->where('main_company_id', $user->main_company_id);
        if ($existing) {
            $uniqueName->ignore($existing->id);
        }
        $bag = $existing ? 'farm-' . $existing->id : 'farm';
        $farm = $request->validateWithBag($bag, [
            'name' => ['required', 'string', 'max:150', $uniqueName],
            'total_area_ha' => 'nullable|numeric|min:0|max:99999999.99',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:80',
            'country' => 'nullable|string|max:80',
            'region' => 'nullable|string|max:100',
            'altitude' => 'nullable|integer|between:0,9000',
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
            'varieties' => 'nullable|string|max:255',
            'responsible' => 'nullable|string|max:150',
            'contact' => 'nullable|string|max:150',
            'has_processing' => 'nullable|boolean',
            'notes' => 'nullable|string|max:2000',
        ], [
            'name.unique' => __('Já existe uma fazenda com este nome.'),
            'latitude.required_with' => __('Informe a latitude e a longitude juntas.'),
            'longitude.required_with' => __('Informe a latitude e a longitude juntas.'),
            'altitude.between' => __('Informe uma altitude entre 0 e 9.000 metros.'),
            'latitude.between' => __('Informe uma latitude entre −90 e 90.'),
            'longitude.between' => __('Informe uma longitude entre −180 e 180.'),
        ], [
            'name' => __('Nome da Fazenda'),
            'total_area_ha' => __('Área total (ha)'),
            'city' => __('Município'),
            'state' => __('Estado / província'),
            'country' => __('País'),
            'region' => __('Região / comunidade'),
            'altitude' => __('Altitude (m)'),
            'latitude' => __('Latitude'),
            'longitude' => __('Longitude'),
            'varieties' => __('Variedades de café'),
            'responsible' => __('Responsável'),
            'contact' => __('Contato'),
            'has_processing' => __('Benefício no local'),
            'notes' => __('Observações'),
        ]);

        try {
            $existing ? $existing->update($farm) : $units->create($farm);
        } catch (QueryException $exception) {
            if (!FarmUnit::where('main_company_id', $user->main_company_id)->where('name', $farm['name'])->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['name' => __('Já existe uma fazenda com este nome.')])->errorBag($bag);
        }

        return redirect()->route('registries.farm-units.index')->with('success', $existing ? __('Fazenda atualizada.') : __('Fazenda cadastrada com sucesso.'));
    }

    public function storePlot(Request $request, ?int $plotId = null)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('farm_full'), 403);
        $existing = $plotId === null ? null : $this->companyPlot($request, $plotId);
        $bag = $existing ? 'plot-' . $existing->id : 'plot';

        $farmRule = Rule::exists('farm_units', 'id')->where('main_company_id', $user->main_company_id);
        $rules = [
            'farm_unit_id' => ['bail', 'required', 'integer', $farmRule],
            'name' => 'required|string|max:150',
            'productive_area_ha' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'regex:/^\d+(?:\.\d{1,2})?$/D'],
            'has_unproductive_area' => 'required|boolean',
            'variety' => 'nullable|string|max:150',
            'planting_year' => 'nullable|integer|min:1900|max:' . \App\Support\OperationalTime::now()->year,
        ];
        if ($request->boolean('has_unproductive_area')) {
            $rules['unproductive_area_ha'] = ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'regex:/^\d+(?:\.\d{1,2})?$/D'];
        }
        $plot = $request->validateWithBag($bag, $rules, [
            'productive_area_ha.regex' => __('Informe a área em hectares com até duas casas decimais.'),
            'unproductive_area_ha.regex' => __('Informe a área em hectares com até duas casas decimais.'),
        ], [
            'farm_unit_id' => __('Fazenda'),
            'name' => __('Nome do talhão'),
            'productive_area_ha' => __('Área produtiva (ha)'),
            'unproductive_area_ha' => __('Área improdutiva (ha)'),
            'planting_year' => __('Ano de plantio'),
        ]);

        $farm = $user->mainCompany->farmUnits()->findOrFail($plot['farm_unit_id']);
        $plots = $farm->plots();
        try {
            if ($existing) {
                $existing->farm()->associate($farm);
                $existing->update($plot + ['unproductive_area_ha' => null]);
            } else {
                $plots->create($plot);
            }
        } catch (QueryException $exception) {
            $conflict = $plots->where('name', $plot['name']);
            if ($existing) {
                $conflict->where('id', '<>', $existing->id);
            }
            if (!$conflict->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages(['name' => __('Já existe um talhão com este nome nesta fazenda.')])->errorBag($bag);
        }

        return redirect()->route('registries.farm-units.index', ['tab' => 'plots'])->with('success', $existing ? __('Talhão atualizado.') : __('Talhão cadastrado com sucesso.'));
    }

    public function destroy(Request $request, int $farmId)
    {
        abort_unless($request->user()->hasPermission('farm_full'), 403);
        $request->user()->mainCompany->farmUnits()->findOrFail($farmId)->delete();

        return redirect()->route('registries.farm-units.index')->with('success', __('Fazenda excluída.'));
    }

    public function destroyPlot(Request $request, int $plotId)
    {
        abort_unless($request->user()->hasPermission('farm_full'), 403);
        $this->companyPlot($request, $plotId)->delete();

        return redirect()->route('registries.farm-units.index', ['tab' => 'plots'])->with('success', __('Talhão excluído.'));
    }

    private function companyPlot(Request $request, int $id): FarmPlot
    {
        return FarmPlot::whereHas('farm', fn ($query) => $query->where('main_company_id', $request->user()->main_company_id))->findOrFail($id);
    }
}
