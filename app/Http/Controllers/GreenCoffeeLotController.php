<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GreenCoffeeLot;
use App\Models\SensoryProfile;
use App\Models\LotAttachment;
use App\Models\InventorySession;
use App\Models\Company;
use App\Models\Farm;
use App\Models\Producer;
use App\Support\OperationalTime;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB; 
use Illuminate\Validation\Rule;

class GreenCoffeeLotController extends Controller
{
public function index(Request $request)
{
    $stockOriginTypes = [
        (new Producer)->getMorphClass() => __('Produtor'),
        (new Farm)->getMorphClass() => __('Fazenda'),
        (new Company)->getMorphClass() => __('Empresa'),
    ];
    $stockFilters = array_filter($request->validate([
        'search' => 'nullable|string|max:255',
        'reference' => 'nullable|string|max:255',
        'supplier' => 'nullable|string|max:255',
        'profile' => 'nullable|integer',
        'origin_type' => ['nullable', Rule::in(array_keys($stockOriginTypes))],
        'process' => 'nullable|string|max:255',
        'location_row' => 'nullable|string|max:20',
        'location_position' => 'nullable|integer|min:1',
        'location_status' => 'nullable|in:addressed,unaddressed',
        'date_start' => 'nullable|date_format:Y-m-d',
        'date_end' => 'nullable|date_format:Y-m-d',
        'min_weight' => 'nullable|numeric|min:0',
        'max_weight' => 'nullable|numeric|min:0',
        'min_bags' => 'nullable|integer|min:0',
        'max_bags' => 'nullable|integer|min:0',
    ]), static fn ($value) => $value !== null && $value !== '');

    $availableLots = GreenCoffeeLot::without('attachments')->where('total_weight', '>', 0)->latest();
    $query = clone $availableLots;

    if (isset($stockFilters['search'])) {
        $term = '%' . $stockFilters['search'] . '%';
        $query->where(function ($query) use ($term) {
            $query->where('origin', 'like', $term)->orWhere('reference', 'like', $term);
        });
    }

    foreach (['reference' => 'reference', 'supplier' => 'origin', 'process' => 'process'] as $filter => $column) {
        if (isset($stockFilters[$filter])) {
            $query->where($column, 'like', '%' . $stockFilters[$filter] . '%');
        }
    }
    foreach (['profile' => 'sensory_profile_id', 'origin_type' => 'origin_type'] as $filter => $column) {
        if (isset($stockFilters[$filter])) {
            $query->where($column, $stockFilters[$filter]);
        }
    }
    foreach (['weight' => 'total_weight', 'bags' => 'quantity_bags'] as $filter => $column) {
        foreach (['min_' => '>=', 'max_' => '<='] as $prefix => $operator) {
            if (isset($stockFilters[$prefix . $filter])) {
                $query->where($column, $operator, $stockFilters[$prefix . $filter]);
            }
        }
    }
    if (isset($stockFilters['date_start'])) {
        $query->where('created_at', '>=', OperationalTime::day($stockFilters['date_start'])->utc());
    }
    if (isset($stockFilters['date_end'])) {
        $query->where('created_at', '<', OperationalTime::day($stockFilters['date_end'])->addDay()->utc());
    }
    if (($stockFilters['location_status'] ?? null) === 'unaddressed') {
        $query->doesntHave('locations');
    } elseif (isset($stockFilters['location_status'])) {
        $query->has('locations');
    }
    if (isset($stockFilters['location_row']) || isset($stockFilters['location_position'])) {
        $query->whereHas('locations', function ($query) use ($stockFilters) {
            if (isset($stockFilters['location_row'])) {
                $query->where('address_row', strtoupper($stockFilters['location_row']));
            }
            if (isset($stockFilters['location_position'])) {
                $query->where('address_pos', $stockFilters['location_position']);
            }
        });
    }

    $lotes = $query->get();
    $operationalLots = $stockFilters ? $availableLots->get() : $lotes;
    $perfis = SensoryProfile::orderBy('name')->get();

    // Cada unidade pode escolher uma planta do armazém. Sem configuração, a view padrão é usada.
    $mapView = auth()->user()->mainCompany->map_view ?? 'default';

    // As chaves de endereço correspondem aos pontos da planta do armazém.
    $mapData = [];
    foreach ($operationalLots as $lote) {
        foreach ($lote->locations as $loc) {
            $coord = strtoupper($loc->address_row . $loc->address_pos);
            $mapData[$coord][] = [
                'id' => $lote->id,
                'color' => $lote->sensoryProfile->color_hex ?? '#777',
                'reference' => $lote->reference
            ];
        }
    }

    $ultimasSaidas = \App\Models\StockMovement::with([
        'lote' => fn ($query) => $query->without(['attachments', 'locations', 'sensoryProfile'])->select(['id', 'reference']),
    ])
        ->where('type', 'out')
        ->latest()
        ->take(2)
        ->get();

    // A tela cria a próxima sessão de inventário quando a unidade ainda não tem uma em andamento.
    $session = InventorySession::where('main_company_id', auth()->user()->main_company_id)
        ->whereIn('status', ['aberto', 'iniciado'])
        ->orderBy('created_at', 'desc')
        ->first();

    if (!$session) {
        $session = InventorySession::create([
            'main_company_id' => auth()->user()->main_company_id,
            'status' => 'aberto',
            'user_id' => Auth::id(),
            'inventory_date' => \App\Support\OperationalTime::now()->toDateString()
        ]);
    }

    $adjustments = DB::table('inventory_adjustments')
        ->where('inventory_session_id', $session->id)
        ->get()
        ->groupBy('green_coffee_lot_id');

    $history = InventorySession::where('main_company_id', auth()->user()->main_company_id)
        ->where('status', 'finalizado')
        ->orderBy('id', 'desc') 
        ->get()
        ->toArray(); 

    return view('green-coffee.index', compact(
        'lotes',
        'operationalLots',
        'stockFilters',
        'stockOriginTypes',
        'perfis', 
        'mapData', 
        'session', 
        'adjustments', 
        'history', 
        'ultimasSaidas',
        'mapView' // Importante para o @include dinâmico na index.blade
    ));
}

public function startInventory(Request $request)
{
    $session = InventorySession::where('main_company_id', auth()->user()->main_company_id)
        ->where('status', 'aberto')
        ->first();

    if (!$session) return response()->json(['error' => __('Sessão não encontrada.')], 422);
    
    try {
        DB::transaction(function () use ($session) {
            $mainCompanyId = auth()->user()->main_company_id;
            $lotesComEstoque = GreenCoffeeLot::with('locations')->where('total_weight', '>', 0)->get();

            foreach ($lotesComEstoque as $lote) {
                if ($lote->locations->count() > 0) {
                    // O peso esperado entra uma vez por lote, mesmo com vários endereços.
                    $primeiraLinha = true;
                    foreach ($lote->locations as $loc) {
                        $pesoNaLocalizacao = ($loc->quantity_bags * ($lote->unit_weight ?: 60)) + $loc->remainder_weight;
                        $expectativaSistema = $primeiraLinha ? $lote->total_weight : 0;
                        
                        DB::table('inventory_adjustments')->insert([
                            'main_company_id'      => $mainCompanyId,
                            'inventory_session_id' => $session->id,
                            'green_coffee_lot_id'  => $lote->id,
                            'new_address_row'      => strtoupper($loc->address_row),
                            'new_address_pos'      => $loc->address_pos,
                            'closed_bags'          => $loc->quantity_bags,
                            'bag_weight'           => $lote->unit_weight ?: 60,
                            'remainder_weight'     => $loc->remainder_weight,
                            'physical_weight'      => $pesoNaLocalizacao,
                            'system_weight'        => $expectativaSistema,
                            'difference_kg'        => $pesoNaLocalizacao - $expectativaSistema,
                            'created_at'           => now(),
                            'updated_at'           => now()
                        ]);
                        $primeiraLinha = false; 
                    }
                }
            }
            $session->update(['status' => 'iniciado', 'inventory_date' => \App\Support\OperationalTime::now()->toDateString()]);
        });
        return response()->json(['success' => true]);
    } catch (\Exception $e) {
        return response()->json(['error' => 'Erro ao processar: ' . $e->getMessage()], 500);
    }
}

public function storeInventoryAdjustment(Request $request)
{
    $mainCompanyId = auth()->user()->main_company_id;
    $session = InventorySession::where('main_company_id', $mainCompanyId)
        ->where('status', 'iniciado')
        ->first();

    if (!$session) return response()->json(['error' => __('Inicie o inventário.')], 403);

    DB::transaction(function () use ($request, $session, $mainCompanyId) {
        DB::table('inventory_adjustments')
            ->where('inventory_session_id', $session->id)
            ->where('green_coffee_lot_id', $request->lot_id)
            ->delete();

        // A recontagem mantém o peso esperado apenas no primeiro endereço do lote.
        $primeiraLinha = true;
        foreach ($request->locations as $loc) {
            $fisicoLinha = (float)$loc['total_line'];
            $sistemaLinha = $primeiraLinha ? (float)$request->system_weight : 0;

            DB::table('inventory_adjustments')->insert([
                'main_company_id'      => $mainCompanyId,
                'inventory_session_id' => $session->id,
                'green_coffee_lot_id'  => $request->lot_id,
                'new_address_row'      => strtoupper($loc['row']),
                'new_address_pos'      => $loc['pos'],
                'closed_bags'          => $loc['closed_bags'] ?? 0,
                'bag_weight'           => $loc['bag_weight'] ?? 60,
                'remainder_weight'     => $loc['remainder_weight'] ?? 0,
                'physical_weight'      => $fisicoLinha,
                'system_weight'        => $sistemaLinha,
                'difference_kg'        => $fisicoLinha - $sistemaLinha, 
                'reason'               => $request->reason,
                'created_at'           => now(),
                'updated_at'           => now()
            ]);
            $primeiraLinha = false;
        }
    });

    return response()->json(['success' => true]);
}

public function registrarSaida(Request $request)
{
    return DB::transaction(function () use ($request) {
        $lote = GreenCoffeeLot::findOrFail($request->green_coffee_lot_id);

        // A baixa e o histórico de movimentações são gravados na mesma transação.
        $lote->decrement('total_weight', $request->weight);

        $lote->movements()->create([
            'main_company_id' => auth()->user()->main_company_id,
            'user_id' => auth()->id(),
            'location_id' => $request->location_id,
            'type' => 'out',
            'weight' => $request->weight,
            'reason' => $request->reason,
            'notes' => $request->notes,
        ]);

        return redirect()->back()->with('success', __('Saída registrada no histórico!'));
    });
}

public function finishInventory(Request $request)
{
    $session = InventorySession::where('main_company_id', auth()->user()->main_company_id)
        ->where('status', 'iniciado')
        ->first();

    if (!$session) return response()->json(['error' => __('Sessão não encontrada.')], 422);

    $adjustments = DB::table('inventory_adjustments')->where('inventory_session_id', $session->id)->get();

    try {
        DB::transaction(function () use ($session, $adjustments) {
            $totalSessionDiff = 0;
            $lotsToProcess = $adjustments->groupBy('green_coffee_lot_id');

            foreach ($lotsToProcess as $lotId => $adjs) {
                $lote = GreenCoffeeLot::find($lotId);
                if (!$lote) continue;

                $totalPhysicalLot = $adjs->sum('physical_weight');
                $lotDiff = $totalPhysicalLot - $lote->total_weight;

                $lote->total_weight = $totalPhysicalLot;
                $unitWeight = ($lote->unit_weight > 0) ? $lote->unit_weight : 60;
                $lote->quantity_bags = floor($totalPhysicalLot / $unitWeight);
                $lote->save();

                foreach ($adjs as $adj) {
                    DB::table('inventory_adjustments')
                        ->where('id', $adj->id)
                        ->update(['difference_kg' => $adj->physical_weight - $adj->system_weight]);
                }

                // Preserva o histórico ao substituir os endereços pela contagem física.
                $locationIds = $lote->locations->pluck('id');
                \App\Models\StockMovement::whereIn('location_id', $locationIds)->update(['location_id' => null]);

                $lote->locations()->delete();

                foreach ($adjs as $adj) {
                    if (!empty($adj->new_address_row) && !empty($adj->new_address_pos)) {
                        $lote->locations()->create([
                            'main_company_id' => auth()->user()->main_company_id,
                            'address_row' => strtoupper($adj->new_address_row),
                            'address_pos' => $adj->new_address_pos,
                            'quantity_bags' => floor($adj->physical_weight / $unitWeight),
                            'remainder_weight' => fmod($adj->physical_weight, $unitWeight)
                        ]);
                    }
                }
                
                $totalSessionDiff += $lotDiff;
            }
            
            $session->update(['status' => 'finalizado', 'total_diff_kg' => $totalSessionDiff]);
        });

        return response()->json(['success' => true]);

    } catch (\Exception $e) {
        return response()->json(['error' => 'Erro ao processar banco: ' . $e->getMessage()], 500);
    }
}

public function getInventoryDetail($id)
{
    $session = InventorySession::where('main_company_id', auth()->user()->main_company_id)
        ->with('user')
        ->findOrFail($id);
    
    $adjustments = DB::table('inventory_adjustments')
        ->join('green_coffee_lots', 'inventory_adjustments.green_coffee_lot_id', '=', 'green_coffee_lots.id')
        ->where('inventory_session_id', $id)
        ->select(
            'green_coffee_lots.reference',
            DB::raw('SUM(inventory_adjustments.system_weight) as system_weight'),
            DB::raw('SUM(inventory_adjustments.physical_weight) as physical_weight'),
            DB::raw('SUM(inventory_adjustments.physical_weight - inventory_adjustments.system_weight) as difference_kg'),
            DB::raw('MAX(inventory_adjustments.reason) as reason')
        )
        ->groupBy('green_coffee_lots.id', 'green_coffee_lots.reference')
        ->get();

    return response()->json([
        'session' => $session,
        'inventory_date_label' => \App\Support\OperationalTime::day($session->inventory_date)->format(__('d/m/Y')),
        'adjustments' => $adjustments,
    ]);
}

public function store(Request $request) { 
    $request->validate(['reference' => 'required', 'origin' => 'required', 'sensory_profile_id' => 'required', 'unit_weight' => 'required', 'locations' => 'required', 'quantity_bags' => 'required', 'total_weight' => 'required']); 
    $lote = new GreenCoffeeLot(); 
    $lote->main_company_id = auth()->user()->main_company_id;
    $lote->user_id = Auth::id(); 
    $lote->reference = $request->reference; 
    $lote->origin = $request->origin; 
    $lote->origin_id = $request->origin_id; 
    $lote->origin_type = $request->origin_type; 
    $lote->sensory_profile_id = $request->sensory_profile_id; 
    $lote->unit_weight = $request->unit_weight; 
    $lote->quantity_bags = $request->quantity_bags; 
    $lote->total_weight = $request->total_weight; 
    $lote->save(); 
    foreach ($request->locations as $loc) { 
        if (!empty($loc['row'])) { 
            $lote->locations()->create([
                'main_company_id' => auth()->user()->main_company_id, //
                'address_row' => strtoupper($loc['row']), 
                'address_pos' => $loc['pos'], 
                'quantity_bags' => (int)$loc['bags'], 
                'remainder_weight' => $loc['remainder'] ?? 0
            ]); 
        } 
    } 
    return redirect()->route('estoque.index')->with('success', __('Lote registrado!'));
}

public function destroy($id)
{
    try {
        $attachments = DB::transaction(function () use ($id) {
            $lote = GreenCoffeeLot::where('main_company_id', auth()->user()->main_company_id)
                ->with('roastDemands.batches')
                ->lockForUpdate()
                ->findOrFail($id);
            DB::table('inventory_adjustments')->where('green_coffee_lot_id', $id)->delete();
            $lote->locations()->delete();
            foreach ($lote->roastDemands as $demand) {
                $demand->batches()->delete();
                $demand->delete();
            }
            $lote->attachments()->delete();
            $lote->delete();

            return $lote->attachments;
        });
        foreach ($attachments as $attachment) {
            $attachment->disk()->delete($attachment->file_path);
        }
        return redirect()->route('estoque.index')->with('success', __('Lote e todas as demandas vinculadas foram excluídos!'));
    } catch (ModelNotFoundException $e) {
        throw $e;
    } catch (\Exception $e) {
        return redirect()->back()->with('error', __('Erro ao excluir o lote:') . ' ' . $e->getMessage());
    }
}

public function show(Request $request, $id)
{
    $this->authorizeStockAttachments($request);
    $lote = GreenCoffeeLot::where('main_company_id', $request->user()->main_company_id)
        ->with(['movements' => fn ($query) => $query
            ->where('type', 'out')
            ->where('created_at', '>=', now()->subDays(7))
            ->with('location')
            ->latest()])
        ->findOrFail($id);

    return response()->view('green-coffee.partials.modal_info_lote', compact('lote'))
        ->header('Cache-Control', 'private, no-store');
}

public function attachments(Request $request, $id)
{
    $this->authorizeStockAttachments($request);
    $lote = GreenCoffeeLot::where('main_company_id', $request->user()->main_company_id)
        ->without(['sensoryProfile', 'locations'])
        ->findOrFail($id);

    return response()->view('green-coffee.partials.modal_anexos_lote', compact('lote'))
        ->header('Cache-Control', 'private, no-store');
}

public function storeAttachment(Request $request, $id)
{
    $this->authorizeStockAttachments($request, true);
    $request->merge(['files' => Arr::wrap($request->file('files', $request->file('file')))]);
    $validated = $request->validate([
        'files' => ['required', 'array', 'max:10'],
        'files.*' => ['required', 'file', 'max:2048'],
    ], [], [
        'files' => __('arquivos'),
        'files.*' => __('arquivo'),
    ]);

    $paths = [];
    try {
        DB::transaction(function () use ($request, $id, $validated, &$paths) {
            $lote = GreenCoffeeLot::where('main_company_id', $request->user()->main_company_id)
                ->without(['attachments', 'sensoryProfile', 'locations'])
                ->lockForUpdate()
                ->findOrFail($id);

            foreach ($validated['files'] as $file) {
                $path = $file->store(LotAttachment::DIRECTORY, 'local');
                if ($path === false) {
                    throw new \RuntimeException('Failed to store a green coffee lot attachment.');
                }

                $paths[] = $path;
                $lote->attachments()->create([
                    'main_company_id' => $lote->main_company_id,
                    'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'file_path' => $path,
                ]);
            }
        });
    } catch (\Throwable $exception) {
        Storage::disk('local')->delete($paths);
        throw $exception;
    } 

    if ($request->expectsJson()) {
        return response()->noContent();
    }

    return back()->with('success', __('Anexo salvo!'));
}

public function showAttachment(Request $request, $id)
{
    $this->authorizeStockAttachments($request);
    $attachment = $this->findAttachment($request, $id);
    $disk = $attachment->disk();
    abort_unless($disk->exists($attachment->file_path), 404);

    $mimeType = $request->boolean('download') ? null : $attachment->previewMimeType();
    $fileName = preg_replace('~[/\\\\\x00-\x1F\x7F]+~', '_', $attachment->file_name);

    return response()->file($disk->path($attachment->file_path), [
        'Content-Type' => $mimeType ?? 'application/octet-stream',
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'private, no-store',
    ])->setPrivate()->setContentDisposition($mimeType ? 'inline' : 'attachment', $fileName);
}

public function destroyAttachment(Request $request, $id)
{
    $this->authorizeStockAttachments($request, true);
    $attachment = $this->findAttachment($request, $id);
    $attachment->delete();
    $attachment->disk()->delete($attachment->file_path);

    if ($request->expectsJson()) {
        return response()->noContent();
    }

    return redirect()->back()->with('success', __('Anexo removido!'));
}

private function findAttachment(Request $request, $id): LotAttachment
{
    return LotAttachment::where('main_company_id', $request->user()->main_company_id)->findOrFail($id);
}

private function authorizeStockAttachments(Request $request, bool $write = false): void
{
    $user = $request->user();
    abort_unless($user->mainCompany?->mod_stock && (
        $user->hasPermission('green_coffee_full') || (!$write && $user->hasPermission('green_coffee_view'))
    ), 403);
}

public function capture($id) { 
    $lote = GreenCoffeeLot::where('main_company_id', auth()->user()->main_company_id)->findOrFail($id); 
    session(['captured_lot' => $lote->id, 'captured_lot_name' => $lote->reference]); 
    return redirect()->back()->with('success', __('Lote capturado!'));
}

public function clearCapture() { 
    session()->forget(['captured_lot', 'captured_lot_name']); 
    return redirect()->back()->with('info', 'Lote solto.'); 
}

}
