<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckMainCompanyStatus
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && auth()->user()->mainCompany) {
            
            if (!auth()->user()->mainCompany->is_active) {

                // Revoga o token da API. No navegador, a suspensão encerra a sessão.
                if ($request->is('api/*') || $request->expectsJson()) {
                    $token = $request->user()->currentAccessToken();
                    if ($token) {
                        $token->delete();
                    }
                    return response()->json(['message' => __('O acesso desta unidade está suspenso.')], 403);
                }

                auth()->guard('web')->logout();
                
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
                
                return redirect()->route('identify')->withErrors(['cnpj' => __('Acesso suspenso para esta unidade.')]);
            }
        }

        return $next($request);
    }
}