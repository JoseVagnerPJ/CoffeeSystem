<?php

namespace App\Http\Controllers;

use App\Models\CuppingProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CuppingProfileController extends Controller
{
    /**
     * Lista os perfis de prova da empresa logada.
     */
    public function index()
    {
        $profiles = CuppingProfile::where('main_company_id', Auth::user()->main_company_id)
            ->latest()
            ->get();

        return view('registries.cupping-profiles.index', compact('profiles'));
    }

    /**
     * Salva um novo perfil de prova.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $data = $request->only(['name', 'description']);
        $data['main_company_id'] = Auth::user()->main_company_id;

        CuppingProfile::create(array_merge($data, $this->checkboxValues($request)));

        return redirect()->route('registries.cupping-profiles.index')
            ->with('success', __('Perfil de prova criado com sucesso!'));
    }

    /**
     * Atualiza um perfil existente.
     */
    public function update(Request $request, $id)
    {
        $profile = CuppingProfile::where('main_company_id', Auth::user()->main_company_id)
            ->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $data = $request->only(['name', 'description']);

        $profile->update($profile->preset ? $data : array_merge($data, $this->checkboxValues($request)));

        return redirect()->route('registries.cupping-profiles.index')
            ->with('success', __('Perfil atualizado com sucesso!'));
    }

    /**
     * Remove um perfil de prova.
     */
    public function destroy($id)
    {
        $profile = CuppingProfile::where('main_company_id', Auth::user()->main_company_id)
            ->findOrFail($id);

        if ($profile->preset) {
            return back()->with('error', __('Os perfis padrão ficam disponíveis para todas as empresas.'));
        }

        if ($profile->main_company_id !== Auth::user()->main_company_id) {
            return back()->with('error', __('Ação não autorizada.'));
        }

        $profile->delete();

        return redirect()->route('registries.cupping-profiles.index')
            ->with('success', __('Perfil removido com sucesso!'));
    }

    private function checkboxValues(Request $request): array
    {
        $fields = [
            'eval_fragrance', 'eval_flavor', 'eval_aftertaste', 'eval_acidity',
            'eval_body', 'eval_balance', 'eval_uniformity', 'eval_clean_cup',
            'eval_sweetness', 'eval_overall', 'eval_defects',
            'show_roast_level', 'show_fragrance_scales', 'show_intensity_scales', 'show_defect_details',
        ];

        // O navegador omite os checkboxes desmarcados ao enviar o formulário.
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = $request->has($field);
        }

        return $values;
    }
}
