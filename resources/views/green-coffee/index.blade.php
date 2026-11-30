@extends('layouts.app')

@section('workspace-jquery', '1')

@section('title', __('Estoque Verde'))

@section('content')
@include('reports.print-styles')
<style>
    /* PADRONIZAÇÃO E ALINHAMENTO */
    .btn-action { width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; transition: all 0.2s; border-radius: 8px; border: 1px solid var(--q-border, #dee2e6); background: var(--q-surface, white); text-decoration: none; cursor: pointer; }
    .btn-action:hover { transform: scale(1.1); color: inherit; }
    .card-action { transition: transform 0.2s, box-shadow 0.2s; border: none !important; cursor: pointer; border-radius: 12px; }
    .card-action:hover { transform: translateY(-3px); box-shadow: 0 8px 15px rgba(0,0,0,0.1) !important; }
    
    .op-block { border: 2px solid var(--q-border, #dee2e6); border-radius: 15px; padding: 0.8rem; background: var(--q-surface, #fff); }

    @media screen {
        .stock-page {
            max-width: 110rem;
            margin-inline: auto;
            container: stock / inline-size;
        }
    }

    .stock-overview {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.75rem;
    }

    .stock-cards {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.5rem;
    }

    .stock-cards > * {
        min-height: 5.5rem;
        overflow-wrap: anywhere;
    }

    .stock-cards > .stat-card-kpi { grid-column: span 3; }
    .stock-cards > .card-action { grid-column: span 2; padding-inline: 0.125rem; }
    .stock-cards .card-action .small { font-size: clamp(0.625rem, 3.5cqi, 0.875rem); line-height: 1.2; }

    #stockLotModal .modal-dialog { max-width: min(var(--bs-modal-width), calc(100% - 1rem)); }
    
    .map-container-side {
        background-color: var(--q-surface, #fff);
        border: 2px solid var(--q-border, #dee2e6);
        border-radius: 20px;
        padding: 8px;
        aspect-ratio: 1 / 1;
        width: 100%;
        max-width: 22.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        justify-self: center;
        pointer-events: none;
    }

    @container stock (min-width: 40rem) {
        .stock-cards { grid-template-columns: repeat(2, minmax(0, 1fr)) repeat(3, min(20%, 13rem)); }
        .stock-cards > * { min-height: 105px; }
        .stock-cards > .stat-card-kpi,
        .stock-cards > .card-action { grid-column: auto; }
    }

    @container stock (min-width: 58rem) {
        .stock-overview { grid-template-columns: minmax(0, 1fr) min(28%, 22.5rem); }
        .map-container-side {
            aspect-ratio: auto;
            contain: size;
        }
    }

    .stat-card-kpi { border-radius: 12px; display: flex; flex-direction: column; justify-content: center; padding: 1rem !important; container-type: inline-size; }
    .stock-kpi-weight { font-size: clamp(0.95rem, 24cqi, 1.75rem); white-space: nowrap; }
    .stock-kpi-weight small { font-size: 0.6em; }
    
    .btn-main-receive { 
        background-color: #198754 !important; 
        color: white !important;
        border-radius: 12px; font-weight: 800; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; border: none;
    }

    .btn-main-inventory { 
        background-color: #ffc107 !important; 
        color: #261809 !important;
        border-radius: 12px; font-weight: 800; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; border: none;
    }

    /* ESTILO DO NOVO BOTÃO DE SAÍDA */
    .btn-main-exit { 
        background-color: #dc3545 !important; 
        color: white !important;
        border-radius: 12px; font-weight: 800; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; border: none;
    }

    .feed-title { font-size: 0.65rem; font-weight: 800; color: var(--q-muted, #6c757d); text-transform: uppercase; margin-bottom: 5px; display: flex; align-items: center; gap: 5px; }
    .feed-item { font-size: 0.7rem; padding: 3px 0; border-bottom: 1px solid #f1f1f1; display: flex; justify-content: space-between; align-items: center; }

    .table-no-hover tbody tr:hover { background-color: rgba(191, 163, 126, 0.05) !important; }
    .pallet-highlight { stroke: #ffc107 !important; stroke-width: 15 !important; filter: drop-shadow(0 0 15px gold); }

    @media print {
        main > :not(.fade-in):not(#modalHistoricoDetalhe),
        main > .fade-in > :not(#printable-table),
        body:has(#modalHistoricoDetalhe.show) main > .fade-in { display: none !important; }
        main > .fade-in { padding: 0 !important; }
        #printable-table table { font-size: 9pt; }
        #printable-table th, #printable-table td { padding: 4px 7px; }
    }
</style>

<div class="stock-page fade-in px-2 px-md-3 pt-3">
    <div class="stock-overview no-print">
        <div>
            <div class="op-block mb-2 shadow-sm py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h2 class="h5 fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Gestão de Estoque Verde') }}</h2>
                @include('components.list-report-button')
            </div>

            <div class="stock-cards mb-2">
                <div class="card stat-card-kpi shadow-sm text-white border-0" style="background: var(--coffee-brown);">
                    <small class="text-uppercase opacity-75 fw-bold" style="font-size: 0.6rem; color: var(--coffee-gold);">{{ __('Sacas') }}</small>
                    <div class="h3 fw-bold mb-0">{{ $operationalLots->sum('quantity_bags') }}</div>
                </div>
                <div class="card stat-card-kpi shadow-sm text-white border-0" style="background: var(--coffee-brown);">
                    <small class="text-uppercase opacity-75 fw-bold" style="font-size: 0.6rem; color: var(--coffee-gold);">{{ __('Peso Total') }}</small>
                    <div class="h3 fw-bold mb-0 stock-kpi-weight">{{ \App\Support\LocalizedNumber::format($operationalLots->sum('total_weight'), 0) }}<small> kg</small></div>
                </div>
                @if(auth()->user()->hasPermission('green_coffee_full'))
                    <button class="btn btn-main-receive card-action shadow-sm" data-bs-toggle="modal" data-bs-target="#modalRecebimento">
                        <i class="bi bi-plus-circle-fill fs-3"></i>
                        <span class="small">{{ __('RECEBIMENTO') }}</span>
                    </button>
                    <button class="btn btn-main-inventory card-action shadow-sm" data-bs-toggle="modal" data-bs-target="#modalInventario">
                        <i class="bi bi-clipboard-check-fill fs-3"></i>
                        <span class="small">{{ __('INVENTÁRIO') }}</span>
                    </button>
                    <button class="btn btn-main-exit card-action shadow-sm" data-bs-toggle="modal" data-bs-target="#modalSaida">
                        <i class="bi bi-box-arrow-up fs-3"></i>
                        <span class="small">{{ __('REGISTRAR SAÍDA') }}</span>
                    </button>
                @else
                    <button class="btn btn-main-receive card-action shadow-sm opacity-50" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                        <i class="bi bi-lock-fill fs-3"></i>
                        <span class="small">{{ __('RECEBIMENTO') }}</span>
                    </button>
                    <button class="btn btn-main-inventory card-action shadow-sm opacity-50" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                        <i class="bi bi-lock-fill fs-3"></i>
                        <span class="small">{{ __('INVENTÁRIO') }}</span>
                    </button>
                    <button class="btn btn-main-exit card-action shadow-sm opacity-50" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                        <i class="bi bi-lock-fill fs-3"></i>
                        <span class="small">{{ __('REGISTRAR SAÍDA') }}</span>
                    </button>
                @endif
            </div>

            <div class="row g-2 mb-2">
                <div class="col-md-6">
                    <div class="op-block shadow-sm h-100" style="min-height: 90px;">
                        <div class="feed-title"><i class="bi bi-arrow-down-circle-fill text-success"></i> {{ __('Últimos Recebimentos') }}</div>
                        @foreach($operationalLots->sortByDesc('created_at')->take(2) as $recente)
                            <div class="feed-item">
                                <div class="d-flex align-items-center overflow-hidden">
                                    <span class="text-truncate me-2 fw-bold">{{ $recente->reference }}</span>
                                    <small class="text-muted" style="font-size: 0.6rem;">{{ \App\Support\OperationalTime::local($recente->created_at)->format(__('d/m/Y') . ' - H:i:s') }}</small>
                                </div>
                                <span class="fw-bold text-nowrap text-success">+{{ \App\Support\LocalizedNumber::format($recente->total_weight, 1) }}kg</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="op-block shadow-sm h-100" style="min-height: 90px;">
                        <div class="feed-title"><i class="bi bi-arrow-up-circle-fill text-danger"></i> {{ __('Últimas Saídas') }}</div>
                        @isset($ultimasSaidas)
                            @foreach($ultimasSaidas as $saida)
                                <div class="feed-item">
                                    <div class="d-flex align-items-center overflow-hidden flex-grow-1">
                                        <span class="text-truncate me-2 fw-bold">{{ $saida->lote->reference ?? __('Lote') }}</span>
                                        <small class="text-muted me-2" style="font-size: 0.6rem;">{{ \App\Support\OperationalTime::local($saida->created_at)->format('d/m/Y - H:i:s') }}</small>
                                        
                                        <small class="text-truncate text-muted opacity-75" 
                                            style="font-size: 0.55rem; max-width: 130px;" 
                                            title="{{ $saida->reason }}">
                                            {{ $saida->reason }}
                                        </small>
                                    </div>
                                    <span class="fw-bold text-danger text-nowrap ms-2">-{{ \App\Support\LocalizedNumber::format($saida->weight, 1) }}kg</span>
                                </div>
                            @endforeach
                        @else
                            <div class="text-center py-2 small text-muted italic">{{ __('Nenhuma saída recente registrada.') }}</div>
                        @endisset
                    </div>
                </div>
            </div>

        </div>

        <div class="map-container-side shadow-sm">
            @include('green-coffee.maps.' . $mapView, ['mapData' => $mapData])
        </div>
    </div>

    {{-- TABELA DE LOTES GERAL --}}
    <div id="printable-table" class="print-sheet card shadow-sm border-0 p-3 p-md-4 mt-3" style="border-radius: 15px;">
        <div class="d-none d-print-block">
            @include('reports.print-header', ['reportTitle' => __('Estoque Verde')])
            @include('green-coffee.partials.report_filters')
        </div>
        @include('components.list-toolbar', [
            'tableId' => 'stockLotsTable',
            'searchAction' => route('estoque.index'),
            'searchParameters' => \Illuminate\Support\Arr::except($stockFilters, ['search']),
            'placeholder' => __('Fornecedor ou Lote...'),
            'filterModal' => 'stockAdvancedFilters',
            'filterCount' => count(\Illuminate\Support\Arr::except($stockFilters, ['search'])),
        ])
        <div class="table-responsive">
            <table class="table align-middle table-no-hover" id="stockLotsTable" data-list-table>
                <thead class="table-light">
                    <tr class="small text-uppercase text-muted">
                        <th>{{ __('Local') }}</th><th>{{ __('Referência') }}</th><th>{{ __('Fornecedor') }}</th><th>{{ __('Perfil') }}</th><th>{{ __('Peso Total') }}</th><th class="text-center no-print" data-list-skip>{{ __('Ações') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($lotes as $lote)
                    @php $lotCoords = $lote->locations->map(fn($l) => strtoupper($l->address_row . $l->address_pos))->toJson(); @endphp
                    <tr onmouseenter="highlightOnMap({{ $lotCoords }})" onmouseleave="clearMapHighlight()">
                        <td data-list-values="{{ $lotCoords }}">
                            @foreach($lote->locations as $loc)
                                <span class="badge bg-secondary mb-1" style="font-size: 0.7rem;">{{ $loc->address_row }}{{ $loc->address_pos }}</span>
                            @endforeach
                        </td>
                        <td class="fw-bold">{{ $lote->reference }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $lote->origin }}</div>
                            <div class="text-muted" style="font-size: 0.65rem; text-transform: uppercase;">{{ $stockOriginTypes[$lote->origin_type] ?? __('—') }}</div>
                        </td>
                        <td>
                            @if($lote->sensoryProfile)
                                <span class="badge rounded-pill border text-dark fw-normal" style="background-color: {{ $lote->sensoryProfile->color_hex }}15; border-color: {{ $lote->sensoryProfile->color_hex }};">
                                    {{ $lote->sensoryProfile->name }}
                                </span>
                            @endif
                        </td>
                        <td class="fw-bold" data-sort-value="{{ $lote->total_weight }}">{{ \App\Support\LocalizedNumber::format($lote->total_weight, 1) }}kg</td>
                        <td class="text-center no-print">
                            <div class="d-flex gap-1 justify-content-center">
                                <button type="button" class="btn-action text-info" data-bs-toggle="modal" data-bs-target="#stockLotModal"
                                        data-lot-url="{{ route('estoque.show', $lote->id) }}" data-lot-wide title="{{ __('Informações') }}">
                                    <i class="bi bi-info-circle-fill"></i>
                                </button>
                                <button type="button" class="btn-action text-secondary" data-bs-toggle="modal" data-bs-target="#stockLotModal"
                                        data-lot-url="{{ route('estoque.attachments', $lote->id) }}" title="{{ __('Gerenciar Anexos') }}">
                                    <i class="bi bi-paperclip"></i>
                                </button>
                                
                                @if(auth()->user()->hasPermission('green_coffee_full'))
                                    <form action="{{ route('estoque.destroy', $lote->id) }}" method="POST" onsubmit="return confirm({{ json_encode(__('Excluir este lote permanentemente?'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-action text-danger" title="{{ __('Excluir Lote') }}">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="btn-action text-muted" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                        <i class="bi bi-lock-fill"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted small italic">{{ __('Nenhum lote localizado no armazém.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function highlightOnMap(coords) {
        coords.forEach(c => {
            const slot = document.querySelector(`#pallet-${c} .pallet-rect`);
            if (slot) slot.classList.add('pallet-highlight');
        });
    }
    function clearMapHighlight() {
        document.querySelectorAll('.pallet-rect').forEach(p => p.classList.remove('pallet-highlight'));
    }

</script>

@include('green-coffee.partials.modal_create_lote')
@include('green-coffee.partials.modal_lote')

{{-- MODAIS GLOBAIS --}}
@include('green-coffee.partials.modal_inventario', ['lotes' => $operationalLots])
@include('green-coffee.partials.modal_detalhe_inventario')
@include('green-coffee.partials.modal_saidas', ['lotes' => $operationalLots])
@include('green-coffee.partials.modal_filter')

@endsection
