<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Farm;
use App\Models\Producer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    private const TYPES = [
        'producer' => ['model' => Producer::class, 'tab' => 'producers'],
        'farm' => ['model' => Farm::class, 'tab' => 'farms'],
        'company' => ['model' => Company::class, 'tab' => 'companies'],
    ];

    private const LINK_TARGETS = [
        'producer' => ['farm', 'company'],
        'farm' => ['company'],
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('supplier_view') || $user->hasPermission('supplier_full'), 403);
        $activeTab = $this->tab($request->query('filter_type'), $request->query('tab', 'producers'));
        $companyId = $user->main_company_id;
        $linked = function ($relation) use ($companyId) {
            $related = $relation->getRelated();
            return $relation->wherePivot('main_company_id', $companyId)
                ->where($related->qualifyColumn('main_company_id'), $companyId)
                ->where($related->qualifyColumn('is_active'), true)
                ->orderBy($related->qualifyColumn('name'))->distinct();
        };

        $producersQuery = $this->suppliers($request, 'producer')->with([
            'farms' => $linked, 'farms.companies' => $linked, 'companies' => $linked, 'samples',
        ]);
        $farmsQuery = $this->suppliers($request, 'farm')->with([
            'producers' => $linked, 'companies' => $linked, 'samples',
        ]);
        $companiesQuery = $this->suppliers($request, 'company')->with([
            'farms' => $linked, 'farms.producers' => $linked, 'producers' => $linked, 'samples',
        ]);

        if ($search = $request->query('search')) {
            $producersQuery->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('cpf', 'like', "%{$search}%"));
            $farmsQuery->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%"));
            $companiesQuery->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('cnpj', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%"));
        }
        if ($request->filled('filter_state')) {
            $farmsQuery->where('state', 'like', "%{$request->filter_state}%");
            $companiesQuery->where('state', 'like', "%{$request->filter_state}%");
        }
        if ($request->filled('filter_intl')) {
            $farmsQuery->where('is_international', true);
            $companiesQuery->where('is_international', true);
        }
        if ($request->filled('filter_altitude')) {
            $farmsQuery->where('altitude', '>=', $request->filter_altitude);
        }
        if ($request->filled('filter_variety')) {
            $farmsQuery->where('varieties_tags', 'like', "%{$request->filter_variety}%");
        }
        if ($request->filled('filter_action')) {
            $companiesQuery->where('action_type', $request->filter_action);
        }

        $producers = $producersQuery->latest()->get();
        $farms = $farmsQuery->latest()->get();
        $companies = $companiesQuery->latest()->get();
        $latestEdits = DB::table('supplier_changes')
            ->whereIn('id', DB::table('supplier_changes')->selectRaw('MAX(id)')
                ->where('main_company_id', $companyId)
                ->where('action', 'updated')
                ->groupBy('supplier_type', 'supplier_id'))
            ->get()->keyBy(fn ($change) => $change->supplier_type . ':' . $change->supplier_id);

        return view('registries.suppliers.index', compact('producers', 'farms', 'companies', 'activeTab', 'latestEdits'));
    }

    public function search(Request $request)
    {
        $query = $request->get('search');
        $results = [];
        foreach (['company' => 'Empresa', 'producer' => 'Produtor', 'farm' => 'Fazenda'] as $type => $label) {
            $matches = $this->suppliers($request, $type)->where('name', 'like', "%{$query}%")->limit(5)->get();
            foreach ($matches as $supplier) {
                $results[] = ['id' => $supplier->id, 'type' => get_class($supplier), 'name' => $supplier->name, 'label' => $label];
            }
        }

        return response()->json($results);
    }

    public function inactivate(Request $request, string $type, int $id)
    {
        $item = $this->suppliers($request, $type)->findOrFail($id);
        $item->update(['is_active' => false]);

        return $this->backToTab($type)->with('success', __('Removido!'));
    }

    public function storeProducer(Request $request)
    {
        return $this->store($request, 'producer');
    }

    public function storeFarm(Request $request)
    {
        return $this->store($request, 'farm');
    }

    public function storeCompany(Request $request)
    {
        return $this->store($request, 'company');
    }

    private function store(Request $request, string $type)
    {
        $model = self::TYPES[$type]['model'];
        $model::create($this->supplierData($request, $type) + [
            'main_company_id' => $request->user()->main_company_id,
        ]);

        return $this->backToTab($type);
    }

    public function update(Request $request, string $type, int $id)
    {
        DB::transaction(function () use ($request, $type, $id) {
            $supplier = $this->suppliers($request, $type)->lockForUpdate()->findOrFail($id);
            $supplier->fill($this->supplierData($request, $type, $supplier));
            if ($supplier->isDirty()) {
                $fields = array_keys($supplier->getDirty());
                $supplier->save();
                $this->recordChange($request, 'updated', $type, $id, ['fields' => json_encode($fields)]);
            }
        });

        $request->session()->flash('success', __('Fornecedor atualizado.'));
        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('registries.suppliers.index', ['tab' => $this->tab($type)], false)]);
        }

        return $this->backToTab($type);
    }

    public function capture(Request $request, string $type, int $id)
    {
        abort_unless(isset(self::LINK_TARGETS[$type]), 404);
        $supplier = $this->suppliers($request, $type)->findOrFail($id);
        $this->forgetCapture($request);
        $request->session()->put(["captured_{$type}_id" => $supplier->id, 'captured_name' => $supplier->name]);

        return back();
    }

    public function clearCapture(Request $request)
    {
        $this->forgetCapture($request);

        return back();
    }

    public function link(Request $request, string $type, int $id)
    {
        $sourceType = $request->session()->has('captured_producer_id') ? 'producer' : 'farm';
        $sourceId = $request->session()->get("captured_{$sourceType}_id");
        if (!$sourceId || !in_array($type, self::LINK_TARGETS[$sourceType], true)) {
            return back()->with('error', __('Ação inválida.'));
        }

        $created = DB::transaction(function () use ($request, $sourceType, $sourceId, $type, $id) {
            $pair = $this->lockPair($request, $sourceType, $sourceId, $type, $id);
            if (DB::table('origin_links')->where($pair)->exists()) {
                return false;
            }

            DB::table('origin_links')->insert($pair + ['created_at' => now(), 'updated_at' => now()]);
            $this->recordChange($request, 'linked', $sourceType, $sourceId, ['related_type' => $type, 'related_id' => $id]);

            return true;
        }, 3);

        if (!$created) {
            return back()->with('error', __('Esse vínculo já existe.'));
        }

        $this->forgetCapture($request);

        return $this->backToTab($type)->with('success', __('Vinculado!'));
    }

    public function unlink(Request $request, string $sourceType, int $sourceId, string $targetType, int $targetId)
    {
        $removed = DB::transaction(function () use ($request, $sourceType, $sourceId, $targetType, $targetId) {
            $pair = $this->lockPair($request, $sourceType, $sourceId, $targetType, $targetId);
            if (!DB::table('origin_links')->where($pair)->delete()) {
                return false;
            }
            $this->recordChange($request, 'unlinked', $sourceType, $sourceId, [
                'related_type' => $targetType, 'related_id' => $targetId,
            ]);

            return true;
        }, 3);

        return $removed
            ? back()->with('success', __('Vínculo removido.'))
            : back()->with('error', __('Esse vínculo já foi removido.'));
    }

    private function lockPair(Request $request, string $sourceType, int $sourceId, string $targetType, int $targetId): array
    {
        abort_unless(in_array($targetType, self::LINK_TARGETS[$sourceType] ?? [], true), 404);
        // Criação e remoção adquirem os bloqueios na mesma ordem, inclusive em solicitações simultâneas.
        $this->suppliers($request, $sourceType)->lockForUpdate()->findOrFail($sourceId);
        $this->suppliers($request, $targetType)->lockForUpdate()->findOrFail($targetId);

        return array_replace(
            ['main_company_id' => $request->user()->main_company_id, 'producer_id' => null, 'farm_id' => null, 'company_id' => null],
            [$sourceType . '_id' => $sourceId, $targetType . '_id' => $targetId]
        );
    }

    private function suppliers(Request $request, string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $model = self::TYPES[$type]['model'];

        return $model::where('main_company_id', $request->user()->main_company_id)->where('is_active', true);
    }

    private function supplierData(Request $request, string $type, ?Model $supplier = null): array
    {
        $rules = ['name' => $type === 'company' ? 'required|string|max:150' : 'required|string|max:255'];
        if ($type === 'producer') {
            return $request->validate($rules + ['cpf' => 'nullable|string|max:255', 'contact' => 'nullable|string|max:255']);
        }

        $rules += [
            'is_international' => 'sometimes|boolean', 'city' => 'nullable|string|max:255', 'city_ext' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:2', 'country' => 'nullable|string|max:255',
        ];
        if ($type === 'farm') {
            $rules += ['altitude' => 'required|numeric|between:-999999.99,999999.99', 'district' => 'nullable|string|max:255', 'varieties_tags' => 'nullable|string|max:16000'];
        } else {
            $cnpj = Rule::unique('companies', 'cnpj');
            if ($supplier) {
                $cnpj->ignore($supplier->id);
            }
            $rules += [
                'action_type' => 'nullable|string|max:255', 'cnpj' => ['nullable', 'string', 'max:20', $cnpj],
                'contact' => 'nullable|string|max:255',
            ];
        }

        $data = $request->validate($rules);
        $data['is_international'] = $request->boolean('is_international', $supplier?->is_international ?? false);
        if ($data['is_international']) {
            if (array_key_exists('city_ext', $data)) {
                $data['city'] = $data['city_ext'];
            }
            $data['state'] = null;
        } elseif ($supplier?->is_international) {
            $data['country'] = null;
            if ($type === 'farm') {
                $data['district'] = null;
            }
        }
        unset($data['city_ext']);

        return $data;
    }

    private function recordChange(Request $request, string $action, string $type, int $id, array $details): void
    {
        $actor = $request->user();
        DB::table('supplier_changes')->insert($details + [
            'main_company_id' => $actor->main_company_id,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'supplier_type' => $type,
            'supplier_id' => $id,
            'action' => $action,
            'created_at' => now(),
        ]);
    }

    private function tab(?string $type, string $fallback = 'producers'): string
    {
        return self::TYPES[$type]['tab'] ?? (in_array($fallback, array_column(self::TYPES, 'tab'), true) ? $fallback : 'producers');
    }

    private function backToTab(string $type)
    {
        return redirect()->route('registries.suppliers.index', ['tab' => $this->tab($type)]);
    }

    private function forgetCapture(Request $request): void
    {
        $request->session()->forget(['captured_producer_id', 'captured_farm_id', 'captured_name']);
    }
}
