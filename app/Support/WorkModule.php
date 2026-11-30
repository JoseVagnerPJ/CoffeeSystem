<?php

namespace App\Support;

use App\Models\MainCompany;
use App\Models\User;
use Illuminate\Http\Request;

class WorkModule
{
    public const ROASTING = 'roasting';
    public const LABORATORY = 'lab';
    public const FARMS = 'farms';

    public const OPTIONS = [
        self::ROASTING => ['label' => 'Torrefação', 'icon' => 'bi-fire'],
        self::LABORATORY => ['label' => 'Laboratório', 'icon' => 'bi-clipboard-pulse'],
        self::FARMS => ['label' => 'Fazendas', 'icon' => 'bi-tree'],
        'warehouse' => ['label' => 'Armazém', 'icon' => 'bi-building'],
        'emporium' => ['label' => 'Empório', 'icon' => 'bi-shop'],
        'ecommerce' => ['label' => 'E-commerce', 'icon' => 'bi-cart3'],
    ];

    public const ROASTING_SUBMODULES = [
        'stock' => ['label' => 'Estoque Verde', 'icon' => 'bi-box-seam', 'route' => 'estoque.index', 'path' => 'green-coffee*', 'permission' => 'green_coffee'],
        'roast' => ['label' => 'Gestão de Torras', 'icon' => 'bi-fire', 'route' => 'roasting.index', 'path' => 'roasting*', 'permission' => 'roast'],
    ];

    public static function isEnabled(?MainCompany $company, string $module): bool
    {
        if (isset(self::OPTIONS[$module])) {
            return (bool) $company?->getAttribute('mod_' . $module);
        }

        return isset(self::ROASTING_SUBMODULES[$module])
            && $company?->mod_roasting
            && $company->getAttribute('mod_' . $module);
    }

    public static function landingRoute(User $user, string $module): ?string
    {
        $routes = match ($module) {
            self::ROASTING => [
                'stock' => self::ROASTING_SUBMODULES['stock']['route'],
                'roasting' => self::ROASTING_SUBMODULES['roast']['route'],
            ],
            self::LABORATORY => ['laboratory' => 'laboratorio'],
            default => [],
        };

        foreach ($routes as $area => $route) {
            if (AnalyticsAccess::allows($user, $area)) {
                return $route;
            }
        }

        return null;
    }

    public static function current(Request $request): ?string
    {
        $module = $request->session()->get(self::sessionKey($request));

        if (isset(self::OPTIONS[$module]) && self::isEnabled($request->user()->mainCompany, $module)) {
            return $module;
        }

        self::clear($request);

        return null;
    }

    public static function activate(Request $request, string $module): void
    {
        $request->session()->put(self::sessionKey($request), $module);
    }

    public static function clear(Request $request): void
    {
        $request->session()->forget(self::sessionKey($request));
    }

    private static function sessionKey(Request $request): string
    {
        return 'work_module.' . $request->user()->main_company_id;
    }
}
