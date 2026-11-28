<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\MainCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function createIdentify()
    {
        return view('auth.identify');
    }

    public function storeIdentify(Request $request)
    {
        $request->validate([
            'cnpj' => 'required'
        ]);
        
        $cnpjLimpo = preg_replace('/\D/', '', $request->cnpj);
        
        $company = MainCompany::where('cnpj', $cnpjLimpo)->first();

        if (!$company) {
            return back()->withErrors(['cnpj' => __('Empresa não encontrada com este CNPJ.')]);
        }

        if (!$company->is_active) {
            return back()->withErrors(['cnpj' => __('O acesso para esta empresa está suspenso. Entre em contato com o suporte.')]);
        }

        session([
            'login_company_id'   => $company->id,
            'login_company_name' => $company->name,
            'login_company_logo' => $company->logo
        ]);

        return redirect()->route('login');
    }

    public function create()
    {
        if (!session()->has('login_company_id')) {
            return redirect()->route('identify');
        }
        return view('auth.login');
    }

    public function store(LoginRequest $request)
    {
        $request->authenticate();

        if (Auth::user()->main_company_id !== session('login_company_id')) {
            Auth::logout();
            
            // Descarta também a identificação da unidade para exigir um novo CNPJ.
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'username' => __('Este usuário não possui permissão para acessar esta unidade.'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
