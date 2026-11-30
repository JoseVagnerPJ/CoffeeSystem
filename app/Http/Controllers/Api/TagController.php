<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\Request;

class TagController extends Controller
{
    /**
     * Retorna todas as notas sensoriais cadastradas para o autocomplete do App.
     */
    public function index(Request $request)
    {
        return response()->json(Tag::where('main_company_id', $request->user()->main_company_id)
            ->orderBy('name')->get(['id', 'name']));
    }
}
