<?php

namespace App\Support;

use Illuminate\Http\Request;

class WorkModule
{
    public const ROASTING = 'roasting';

    public const OPTIONS = [
        self::ROASTING => ['label' => 'Torrefação', 'icon' => 'bi-fire'],
        'farms' => ['label' => 'Fazendas', 'icon' => 'bi-tree'],
        'warehouse' => ['label' => 'Armazém', 'icon' => 'bi-building'],
        'emporium' => ['label' => 'Empório', 'icon' => 'bi-shop'],
        'ecommerce' => ['label' => 'E-commerce', 'icon' => 'bi-cart3'],
    ];

    public static function current(Request $request): ?string
    {
        $module = $request->session()->get(self::sessionKey($request));

        return isset(self::OPTIONS[$module]) ? $module : null;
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
