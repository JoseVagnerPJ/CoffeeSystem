<?php

namespace App\Http\Middleware;

use App\Support\WorkModule;
use Closure;
use Illuminate\Http\Request;

class RequireCompanyModule
{
    public function handle(Request $request, Closure $next, string $module)
    {
        abort_unless(WorkModule::isEnabled($request->user()->mainCompany, $module), 403);

        return $next($request);
    }
}
