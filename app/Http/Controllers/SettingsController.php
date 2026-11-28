<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ApplyInterfacePreferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $preferences = $request->validate([
            'locale' => ['required', Rule::in(ApplyInterfacePreferences::LOCALES)],
            'theme' => ['required', Rule::in(ApplyInterfacePreferences::THEMES)],
        ]);

        return redirect()->route('settings')
            ->with('interface_preferences_saved', true)
            ->withCookie(cookie()->forever('interface_locale', $preferences['locale']))
            ->withCookie(cookie()->forever('interface_theme', $preferences['theme']));
    }
}
