<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MainCompany;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'cnpj'        => 'required',
            'username'    => 'required',
            'password'    => 'required',
            'device_name' => 'required',
        ]);

        $cnpjLimpo = preg_replace('/[^0-9]/', '', $request->cnpj);

        // Aceita CNPJs armazenados com ou sem pontuação.
        $company = MainCompany::whereRaw("REPLACE(REPLACE(REPLACE(cnpj, '.', ''), '/', ''), '-', '') = ?", [$cnpjLimpo])->first();

        if (!$company) {
            return response()->json(['message' => __('Empresa não encontrada com este CNPJ.')], 401);
        }

        if (!$company->is_active) {
            return response()->json(['message' => __('O acesso desta unidade está suspenso.')], 403);
        }

        // O login ainda não possui um usuário autenticado. O CNPJ define a unidade da consulta.
        $user = User::withoutGlobalScopes()
            ->where('username', $request->username)
            ->where('main_company_id', $company->id)
            ->where('is_active', true)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => __('Usuário ou senha incorretos para esta unidade.')], 401);
        }

        if (!$user->hasPermission('lab_view') && !$user->hasPermission('lab_full')) {
            return response()->json(['message' => __('Seu perfil não tem permissão para usar este App.')], 403);
        }

        try {
            $plainTextToken = Str::random(40);

            // A tabela de tokens exige o ID da unidade, além dos campos padrão do Sanctum.
            $tokenId = DB::table('personal_access_tokens')->insertGetId([
                'main_company_id' => $user->main_company_id,
                'tokenable_type'  => get_class($user),
                'tokenable_id'    => $user->id,
                'name'            => $request->device_name,
                'token'           => hash('sha256', $plainTextToken),
                'abilities'       => '["*"]',
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            // O Sanctum usa o ID para localizar o token e confere o hash do segredo.
            $token = $tokenId . '|' . $plainTextToken;
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erro interno ao gerar acesso.',
                'error'   => $e->getMessage()
            ], 500);
        }

        return response()->json([
            'token' => $token,
            'can_create_sessions' => $user->hasPermission('lab_full'),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'company_id' => $user->main_company_id
            ]
        ]);
    }
}
