<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToCompany
{
    protected static function bootBelongsToCompany()
    {
        static::addGlobalScope('main_company_id', function (Builder $builder) {
            
            if (app()->runningInConsole()) {
                return;
            }

            $companyId = null;

            // A sessão web define a unidade antes da autenticação.
            if (request()->hasSession() && session()->has('login_company_id')) {
                $companyId = session('login_company_id');
            } 
            
            // Na API, a unidade vem do usuário autenticado pelo token.
            elseif (auth()->check()) {
                $companyId = auth()->user()->main_company_id;
            }

            if ($companyId) {
                $tableName = $builder->getModel()->getTable();
                $builder->where($tableName . '.main_company_id', $companyId);
            }
        });

        static::creating(function ($model) {
            $companyId = null;

            if (request()->hasSession()) {
                $companyId = session('login_company_id');
            }

            if (!$companyId && auth()->check()) {
                $companyId = auth()->user()->main_company_id;
            }
            
            if ($companyId && !$model->main_company_id) {
                $model->main_company_id = $companyId;
            }
        });
    }
}