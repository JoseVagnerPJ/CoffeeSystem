<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SensoryProfile;
use App\Models\SensoryProfileComponent;
use App\Models\Sample;
use Illuminate\Support\Facades\DB;

class SensoryProfileController extends Controller
{
public function index(Request $request)
    {
        $query = SensoryProfile::query();
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('notes', 'LIKE', "%{$search}%");
            });
        }
        // O formulário de lote verde usa a resposta JSON para sugerir perfis sensoriais.
        if ($request->wantsJson() || $request->get('format') == 'json') {
            return response()->json($query->latest()->get());
        }

        $sensoryFilters = array_filter($request->validate([
            'filter_type' => 'nullable|in:0,1',
            'filter_roast' => 'nullable|string|max:255',
            'filter_variety' => 'nullable|string|max:255',
            'filter_notes' => 'nullable|string|max:255',
        ]), static fn ($value) => $value !== null && $value !== '');
        if (isset($sensoryFilters['filter_type'])) {
            $query->where('is_blend', $sensoryFilters['filter_type']);
        }
        if (isset($sensoryFilters['filter_roast'])) {
            $query->where('roast_intensity', $sensoryFilters['filter_roast']);
        }
        if (isset($sensoryFilters['filter_notes'])) {
            $query->where('notes', 'like', '%' . $sensoryFilters['filter_notes'] . '%');
        }
        if (isset($sensoryFilters['filter_variety'])) {
            $query->whereHas('components.sample', fn ($query) => $query->where('variety', 'like', '%' . $sensoryFilters['filter_variety'] . '%'));
        }

        $profiles = $query->latest()->get();
        return view('registries.sensory-profiles.index', compact('profiles', 'sensoryFilters'));
    }
public function store(Request $request)
{
    $request->validate([
        'name' => 'required',
        'sample_id' => 'required|array',
        'percentage' => 'required|array'
    ]);

    $total = array_sum($request->percentage);
    if (abs($total - 100) > 0.01) {
        return redirect()->back()->withInput()->withErrors(['blend_error' => __('A soma deve ser 100%.')]);
    }

    DB::transaction(function () use ($request) {
        $data = $request->only([
            'name', 'roast_intensity', 'color_hex', 'notes', 
            'sweetness', 'acidity', 'body', 'bitterness'
        ]);
        $data['is_blend'] = $request->has('is_blend') ? 1 : 0;

        $profile = SensoryProfile::create($data);

        foreach ($request->sample_id as $index => $id) {
            if ($id) {
                SensoryProfileComponent::create([
                    'sensory_profile_id' => $profile->id,
                    'sample_id' => $id,
                    'percentage' => $request->percentage[$index]
                ]);
            }
        }
    });

    return redirect()->route('registries.sensory-profiles.index')->with('success', __('Perfil cadastrado!'));
}
    public function searchSamples(Request $request)
    {
        $q = $request->get('q');
        
        $samples = Sample::where(function($query) use ($q) {
                $query->where('name', 'LIKE', "%{$q}%")
                      ->orWhere('variety', 'LIKE', "%{$q}%")
                      ->orWhere('supplier_batch', 'LIKE', "%{$q}%");
            })
            ->limit(10)
            ->get(['id', 'name', 'variety', 'supplier_batch']);

        return response()->json($samples);
    }

    public function show($id) {
        $profile = SensoryProfile::with('components.sample.origin')->findOrFail($id);
        return view('registries.sensory-profiles.partials.info', compact('profile'));
    }

    public function destroy($id) {
        SensoryProfile::findOrFail($id)->delete();
        return redirect()->route('registries.sensory-profiles.index')->with('success', __('Perfil removido!'));
    }
}
