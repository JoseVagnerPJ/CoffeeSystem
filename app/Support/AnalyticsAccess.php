<?php

namespace App\Support;

use App\Models\User;

class AnalyticsAccess
{
    public static function allows(User $user, string $area): bool
    {
        $module = match ($area) {
            'stock', 'movements' => 'stock',
            'laboratory' => WorkModule::LABORATORY,
            'roasting' => 'roast',
        };
        $permission = $module === WorkModule::LABORATORY ? 'lab' : WorkModule::ROASTING_SUBMODULES[$module]['permission'];

        return WorkModule::isEnabled($user->mainCompany, $module)
            && ($user->hasPermission($permission . '_view') || $user->hasPermission($permission . '_full'));
    }
}
