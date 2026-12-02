<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\SensoryDescriptors;

class QTasterController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $build = public_path('q-taster-assets/main.dart.js');

        return response()->view('laboratory.q-taster', [
            'buildVersion' => is_file($build) ? filemtime($build) : null,
            'host' => [
                'apiBase' => rtrim(route('laboratory.q-taster.index', [], false), '/') . '/data',
                'csrfToken' => csrf_token(),
                'userId' => (int) $user->id,
                'userName' => $user->name,
                'canCreateSession' => $user->hasPermission('lab_full'),
                'sensoryCatalog' => SensoryDescriptors::catalog(),
                'returnUrl' => route('laboratorio', [], false),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

}
