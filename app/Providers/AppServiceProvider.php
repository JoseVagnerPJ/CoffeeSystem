<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Gate::define('use-q-taster', fn (User $user) => $user->hasPermission('lab_view') || $user->hasPermission('lab_full'));

        // Permissões concedidas pelo perfil são avaliadas antes das regras específicas do Gate.
        Gate::before(function (User $user, $ability) {
            if ($user->hasPermission($ability)) {
                return true;
            }
        });
    }
}
