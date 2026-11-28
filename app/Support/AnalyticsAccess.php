<?php

namespace App\Support;

use App\Models\User;

class AnalyticsAccess
{
    public static function allows(User $user, string $area): bool
    {
        [$module, $permission] = match ($area) {
            'stock', 'movements' => ['mod_stock', 'green_coffee'],
            'laboratory' => ['mod_lab', 'lab'],
            'roasting' => ['mod_roast', 'roast'],
        };

        return (bool) $user->mainCompany?->$module
            && ($user->hasPermission($permission . '_view') || $user->hasPermission($permission . '_full'));
    }
}
