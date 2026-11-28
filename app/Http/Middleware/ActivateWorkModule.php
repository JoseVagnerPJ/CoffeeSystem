<?php

namespace App\Http\Middleware;

use App\Support\WorkModule;
use Closure;
use Illuminate\Http\Request;

class ActivateWorkModule
{
    public function handle(Request $request, Closure $next, string $module)
    {
        WorkModule::activate($request, $module);

        return $next($request);
    }
}
