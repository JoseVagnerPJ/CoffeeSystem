<?php

namespace App\Http\Middleware;

use App\Support\WorkModule;
use Closure;
use Illuminate\Http\Request;

class RoastAccess
{
    public function handle(Request $request, Closure $next, string $mode = 'view')
    {
        $user = $request->user();
        abort_unless(WorkModule::isEnabled($user->mainCompany, 'roast') && (
            $user->hasPermission('roast_full') || ($mode === 'view' && $user->hasPermission('roast_view'))
        ), 403);

        return $next($request);
    }
}
