<?php

namespace App\Http\Controllers;

use App\Models\CuppingItem;
use App\Models\CuppingProfile;
use Illuminate\Http\Request;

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
                'returnUrl' => route('laboratorio', [], false),
                'scaBase' => rtrim(route('laboratory.q-taster.index', [], false), '/') . '/sca/',
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function sca(Request $request, $id)
    {
        $item = CuppingItem::where('main_company_id', $request->user()->main_company_id)
            ->with(['session.profile', 'sample'])->findOrFail($id);
        $session = $item->session;
        abort_unless($session->profile->isQuick(), 404);
        $session->setRelation('items', $item->newCollection([$item]));

        return response()->view('visitor.evaluation', [
            'session' => $session,
            'singleCup' => true,
            'profileFlags' => array_fill_keys(array_merge(array_keys(CuppingProfile::SCORE_FIELDS), CuppingProfile::TECHNICAL_FLAGS), true),
        ])->header('Cache-Control', 'private, no-store')->header('X-Frame-Options', 'SAMEORIGIN');
    }
}
