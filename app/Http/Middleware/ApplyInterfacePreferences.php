<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class ApplyInterfacePreferences
{
    public const LOCALES = ['pt_BR', 'en'];
    public const THEMES = ['light', 'light-sage', 'light-slate', 'dark', 'dark-forest', 'dark-graphite'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->cookie('interface_locale');
        $theme = $request->cookie('interface_theme');
        $palette = in_array($theme, self::THEMES, true) ? $theme : 'light';

        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : 'pt_BR');
        View::share('interfaceTheme', explode('-', $palette, 2)[0]);
        View::share('interfacePalette', $palette);

        return $next($request);
    }
}
