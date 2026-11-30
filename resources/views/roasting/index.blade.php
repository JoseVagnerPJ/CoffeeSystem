@extends('layouts.app')

@section('title', __('Gestão de Torrefação'))
@if($canOperate && $machines->isNotEmpty())
    @section('workspace-jquery', '1')
@endif

@section('content')
@if($machines->isNotEmpty())
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    @if($canOperate)
        <script defer src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    @endif
@endif

<style>
    :root { 
        --p-yellow: #FFD600; 
        --p-brown: #4E342E; 
        --p-purple: #9C27B0; 
    }
    
    /* --- BLOQUEIO DE SELEÇÃO AZUL --- */
    .dragging-active, .dragging-active * {
        user-select: none !important;
        -webkit-user-select: none !important;
        -moz-user-select: none !important;
        -ms-user-select: none !important;
    }

    /* Layout Geral */
    .kpi-mini { padding: 0.5rem 0.8rem; border-radius: 10px; background: var(--q-surface, #fff); border: 1px solid var(--q-border, #eee); height: 75px; display: flex; flex-direction: column; justify-content: center; transition: all 0.3s; overflow: hidden; }
    .kpi-mini .val { font-size: 1.1rem; font-weight: 800; color: var(--q-coffee-ink, var(--p-brown)); line-height: 1.2; }
    .btn-add-kpi { height: 75px; border-radius: 10px; border: none; background: #198754; color: white; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; transition: 0.3s; }

    /* Navegação de Máquinas */
    .machine-nav-container { 
        position: relative; background: var(--q-surface, #fff); border-radius: 12px; padding: 0;
        border: 1px solid var(--q-border, #e0e0e0); box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        display: flex; align-items: center; height: 60px; overflow: hidden;
    }
    .machine-track-wrapper { overflow-x: auto; scrollbar-width: none; margin: 0 45px; width: 100%; }
    .machine-track { display: flex; gap: 10px; }
    .btn-machine-select { 
        flex: 0 0 calc(33.333% - 7px); background: var(--q-surface, #f8f9fa); border: 1px solid var(--q-border, #eee);
        border-radius: 8px; padding: 5px 10px; cursor: pointer; height: 45px; 
        display: flex; align-items: center; justify-content: center;
        transition: all 0.2s ease; color: var(--q-muted, #666); white-space: nowrap;
    }
    .btn-machine-select.active { border-color: var(--p-brown); background: var(--p-brown); color: #fff; box-shadow: 0 4px 10px rgba(78, 52, 46, 0.2); }
    @media (max-width: 767.98px) { .btn-machine-select { flex-basis: 80%; } }

    .nav-arrow { 
        position: absolute; top: 0; bottom: 0; width: 40px; background: var(--q-surface, #fdfdfd);
        color: var(--q-coffee-ink, var(--p-brown)); border: none; display: flex; align-items: center;
        justify-content: center; cursor: pointer; transition: all 0.2s; font-size: 1.3rem; z-index: 10;
    }
    .nav-arrow#prevBtn { left: 0; border-right: 1px solid var(--q-border, #eee); }
    .nav-arrow#nextBtn { right: 0; border-left: 1px solid var(--q-border, #eee); }

    /* Kanban e Cards */
    .kanban-col { background: var(--q-surface, #fff); border: 1px solid var(--q-border, #d9cec3); border-radius: 15px; padding: 15px; min-height: 22rem; height: 100%; }
    .machine-kanban-board .kanban-col .card-roast {
        border: 1px solid var(--q-border, #d9cec3);
        border-left-width: 8px;
        background-color: var(--q-muted-surface, #f6f0ea) !important;
        border-radius: 12px;
        position: relative;
        overflow: hidden;
    }
    @media (max-width: 767.98px) { .kanban-col { min-height: 5rem; } }
    .roast-chart-area { position: relative; height: 9rem; }
    .roast-chart-message { position: absolute; inset: 0; display: grid; place-items: center; pointer-events: none; }
    .roast-chart-message[hidden] { display: none; }
    
    .sortable-ghost { opacity: 0.4; background-color: var(--q-muted-surface, #d1d1d1) !important; border: 2px dashed #666 !important; }
    .sortable-chosen { box-shadow: 0 15px 30px rgba(0,0,0,0.2) !important; }
    .sortable-drag { opacity: 0.95; transform: rotate(3deg) scale(1.02); cursor: grabbing !important; }

    .expand-trigger { position: absolute; top: 8px; right: 8px; z-index: 10; }
    .expand-trigger[aria-expanded="true"] i { transform: rotate(180deg); }
    .expand-trigger i { display: inline-block; }
    .drag-handle { width: 30px; height: 30px; background: var(--q-surface, #f8f9fa); border: 1px solid var(--q-border, #dee2e6); border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: grab; color: var(--q-muted, #666); margin-right: 20px; transition: 0.2s; }
    .drag-handle:hover { background: var(--p-brown); color: white; }

    /* MONITOR */
    .monitor-foco { background: var(--q-surface, #fff); border: 1px solid var(--q-border, #dee2e6); border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
    .monitor-header { background: var(--q-surface, #f8f9fa); padding: 5px 12px; border-bottom: 1px solid var(--q-border, #eee); display: flex; justify-content: space-between; align-items: center; }
    .monitor-body { padding: 12px; display: flex; align-items: center; justify-content: center; gap: 20px; }
    .cycle-number-med { font-size: 1.8rem; font-weight: 900; color: var(--coffee-gold); line-height: 1; display: flex; flex-direction: column; align-items: center; }
    .cycle-number-med small { font-size: 0.55rem; color: var(--q-muted, #999); text-transform: uppercase; margin-top: -2px; }
    .timer-display-med { font-family: 'Courier New', monospace; font-size: 2.2rem; font-weight: 800; color: var(--q-ink, #333); letter-spacing: -1px; line-height: 1; }
    .monitor-footer { background: var(--q-surface, #fdfdfd); padding: 6px 12px; border-top: 1px dashed var(--q-border, #eee); display: flex; justify-content: space-around; }

    /* Estilos de Ciclo */
    .batch-item-drag { background: var(--q-surface, #fff); border: 1px solid var(--q-border, #eee); border-radius: 6px; padding: 5px 8px; margin-bottom: 6px; display: flex; justify-content: space-between; align-items: center; cursor: grab; font-size: 0.7rem; }
    .batch-item-done-mini { background: var(--q-success-surface, #f8fdf9); border: 1px solid #e1eee2; border-radius: 6px; padding: 8px; margin-bottom: 8px; font-size: 0.6rem; transition: 0.2s; }
    .done-time-row { display: flex; justify-content: space-between; color: var(--q-muted, #777); margin-bottom: 4px; padding-bottom: 4px; border-bottom: 1px solid #eef3ef; }
    
    .tooltip-inner { background-color: var(--p-brown) !important; font-size: 0.95rem !important; padding: 12px 18px !important; max-width: 350px !important; border: 1px solid var(--coffee-gold); }
    .special-tour-badge { background: linear-gradient(45deg, #FFD600, #C0A16B); color: var(--q-coffee-ink, #4E342E); font-size: 0.55rem; font-weight: 900; padding: 2px 8px; border-radius: 50px; text-transform: uppercase; box-shadow: 0 2px 4px rgba(0,0,0,0.1); display: inline-flex; align-items: center; gap: 3px; }
    .tech-label { font-size: 0.5rem; color: var(--q-muted, #aaa); text-transform: uppercase; font-weight: 800; display: block; }
    .tech-val { font-size: 0.7rem; font-weight: 700; color: var(--q-ink, #444); line-height: 1.2; }
    .anim-pulse { animation: pulse-green 2s infinite; }
    @keyframes pulse-green { 0% { transform: scale(0.95); opacity: 0.7; } 70% { transform: scale(1.1); opacity: 1; } 100% { transform: scale(0.95); opacity: 0.7; } }
</style>

<div class="fade-in px-2">
    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    <div class="alert alert-danger" id="roastBoardError" role="alert" hidden></div>
    @if($machines->isEmpty())
        <div class="alert alert-info">{{ __('Nenhum torrador ativo.') }}</div>
    @else
    {{-- KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="row g-2 mb-3">
                <div class="col-6 col-xl-3"><div class="kpi-mini shadow-sm"><small>{{ __('Total Hoje') }}</small><div class="val" id="kpi-global-weight">—</div></div></div>
                <div class="col-6 col-xl-3"><div class="kpi-mini shadow-sm"><small class="text-truncate" id="kpi-machine-name">{{ __('Volume Máquina') }}</small><div class="val" id="kpi-machine-weight">—</div></div></div>
                
                {{-- KPI DE LIMPEZA DIVIDIDO EM DOIS --}}
                <div class="col-6 col-xl-3">
                    <div class="kpi-mini shadow-sm p-0">
                        <div class="row g-0 h-100">
                            <div class="col-6 border-end d-flex flex-column justify-content-center ps-3">
                                <small style="font-size: 0.65rem;">{{ __('Limpeza') }}</small>
                                <div class="val"><span id="clean-current">0</span><small class="fs-6 text-muted">/<span id="clean-threshold">0</span></small></div>
                            </div>
                            <div class="col-6 d-flex flex-column justify-content-center ps-3 bg-light bg-opacity-50">
                            <small style="font-size: 0.65rem;">{{ __('Última em') }}</small>

                            <div class="val" style="font-size: 0.85rem; color: var(--q-muted, #666);" id="clean-last">--/--</div>
                        </div>
                        </div>
                    </div>
                </div>

                @if($canOperate)
                    <div class="col-6 col-xl-3"><button type="button" class="btn-add-kpi shadow-sm w-100" data-bs-toggle="modal" data-bs-target="#modalCreateRoast"><i class="bi bi-plus-circle-fill me-1"></i> {{ __('Nova Demanda') }}</button></div>
                @endif
            </div>
            <div class="machine-nav-container shadow-sm">
                <button type="button" class="nav-arrow" id="prevBtn" data-machine-scroll="-1" aria-label="{{ __('Anterior') }}"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <div class="machine-track-wrapper">
                    <div class="machine-track" id="machineTrack">
                        @foreach($machines as $machine)
                        <button type="button" class="btn-machine-select shadow-sm" aria-pressed="false"
                                data-machine-id="{{ $machine->id }}" data-machine-name="{{ $machine->name }}"
                                data-current="{{ $machine->current_roasts }}" data-threshold="{{ $machine->cleaning_threshold }}"
                                data-last-cleaning="{{ $machine->cleaning_logs_max_cleaned_at ? \App\Support\OperationalTime::local($machine->cleaning_logs_max_cleaned_at)->format(__('d/m H:i')) : '--/--' }}"
                                data-clean-url="{{ route('roasting.machines.clean', $machine->id) }}">
                            <span class="fw-bold text-uppercase text-truncate" style="font-size: 0.75rem;">{{ $machine->name }}</span>
                        </button>
                        @endforeach
                    </div>
                </div>
                <button type="button" class="nav-arrow" id="nextBtn" data-machine-scroll="1" aria-label="{{ __('Próximo') }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            </div>
            @if($canOperate)
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="roastCleanButton"
                        data-bs-toggle="modal" data-bs-target="#roastActionModal" data-roast-action="clean">
                    <i class="bi bi-droplet me-1" aria-hidden="true"></i>{{ __('Registrar limpeza') }}
                </button>
            @endif
        </div>
        <div class="col-lg-4">
            <div class="bg-white p-3 rounded shadow-sm border">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h2 class="h6 fw-bold mb-0">{{ __('Volume de torra') }}</h2>
                    <select class="form-select form-select-sm w-auto" id="roastChartPeriod" aria-label="{{ __('Período do gráfico') }}">
                        <option value="D" {{ request('period') === 'D' ? 'selected' : '' }}>{{ __('Últimas 24 horas') }}</option>
                        <option value="S" {{ !in_array(request('period'), ['D', 'M'], true) ? 'selected' : '' }}>{{ __('Últimos 7 dias') }}</option>
                        <option value="M" {{ request('period') === 'M' ? 'selected' : '' }}>{{ __('Últimos 30 dias') }}</option>
                    </select>
                </div>
                <div class="roast-chart-area">
                    <canvas id="roastChart" role="img" aria-label="{{ __('Volume de torra') }}"></canvas>
                    <small class="roast-chart-message text-muted text-center" id="roastChartMessage" role="status" hidden></small>
                </div>
            </div>
        </div>
    </div>

    @foreach($machines as $machine)
    @php
        $machineDemands = $demandsByMachine->get($machine->id, collect());
    @endphp
    <div class="machine-kanban-board" id="board-machine-{{ $machine->id }}" @if($selectedMachine->id !== $machine->id) hidden @endif>
        <div class="row g-3">
            
            {{-- COLUNA 1: FILA --}}
            <div class="col-md-4">
                <div class="kanban-col shadow-sm">
                    <h6 class="fw-bold mb-3 text-uppercase text-muted small">{{ __('Fila: A Torrar') }}</h6>
                    <div class="sortable-list" id="col-pending-{{ $machine->id }}">
                        @foreach($machineDemands->where('status', 'pending') as $demand)
                        <div class="card card-roast shadow-sm mb-3 demand-card" data-id="{{ $demand->id }}" style="border-left-color: {{ $demand->sensoryProfile->color_hex ?? '#ccc' }} !important;">
                            <button type="button" class="btn btn-sm btn-link expand-trigger text-muted" data-bs-toggle="collapse"
                                    data-bs-target="#exp_pending_{{ $demand->id }}" aria-controls="exp_pending_{{ $demand->id }}"
                                    aria-expanded="false" aria-label="{{ __('Ver ciclos') }}">
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="p-3">
                                <div class="mb-2">
                                    <span class="fw-black text-uppercase d-block pe-4" style="font-size: 1.1rem; color: var(--q-coffee-ink, var(--p-brown)); line-height: 1.1;">{{ $demand->sensoryProfile->name ?? 'PADRÃO' }}</span>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <div>
                                            <strong class="text-muted" style="font-size: 0.75rem;">{{ __('LOTE:') }} {{ $demand->lot->reference }}</strong>
                                            <span class="badge-roast-level ms-1">{{ __($demand->roast_level) }}</span>
                                            <div style="font-size: 0.65rem;" class="mt-1">
                                                <i class="bi bi-person-fill"></i> {{ $demand->mestre->name ?? __('Não definido') }} |
                                                <i class="bi bi-gear-fill"></i> {{ $demand->machine->name ?? 'N/A' }}
                                            </div>
                                        </div>
                                        @if($canOperate)<div class="drag-handle" title="{{ __('Reordenar demanda') }}"><i class="bi bi-grid-3x3-gap-fill" aria-hidden="true"></i></div>@endif
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-end text-end">
                                    <div>
                                        <span class="date-label-small">{{ __('Criado em:') }}</span><br>
                                        <span class="date-text" style="font-size: 0.7rem; font-weight: bold;">
                                            {{ \App\Support\OperationalTime::local($demand->created_at)->format(__('d/m/Y') . ' H:i:s') }}
                                        </span>
                                    </div>
                                    <b class="text-dark fs-5">{{ \App\Support\LocalizedNumber::format($demand->total_weight_requested, 2) }}kg</b>
                                </div>
                                @if($firstPending = $demand->batches->where('status', 'pending')->sortBy('batch_number')->first())
                                    @include('roasting.partials.batch_actions', ['batch' => $firstPending, 'primaryOnly' => true])
                                @endif
                                @include('roasting.partials.split_action')
                            </div>
                            @if($demand->notes)
                                <div class="mt-2 p-1 bg-light border-start border-warning" style="font-size: 0.7rem; color: var(--q-ink, #555); border-left-width: 3px !important;">
                                    <i class="bi bi-chat-left-dots-fill me-1 text-warning"></i> {{ $demand->notes }}
                                </div>
                            @endif
                            <div class="collapse bg-white p-2 border-top" id="exp_pending_{{ $demand->id }}">
                                @foreach($demand->batches as $batch)
                                <div class="px-2 small py-2 border-bottom" @if($batch->notes) data-bs-toggle="tooltip" title="{{ $batch->notes }}" @endif>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span>#{{ $batch->batch_number }}</span>
                                        <span>{{ \App\Support\LocalizedNumber::format($batch->weight_in, 2) }}kg</span>
                                    </div>
                                    @if($batch->status === 'discarded')
                                        <span class="text-danger">{{ __('Descartado') }} {{ $batch->justification }}</span>
                                    @endif
                                    @include('roasting.partials.batch_actions')
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- COLUNA 2: NO TORRADOR --}}
            <div class="col-md-4">
                <div class="kanban-col shadow-sm">
                    <h6 class="fw-bold mb-3 text-uppercase text-dark small"><i class="bi bi-fire me-2"></i>{{ __('No Torrador') }}</h6>
                    <div id="col-active-{{ $machine->id }}">
                        @foreach($machineDemands->whereIn('status', ['roasting', 'awaiting_split_confirmation']) as $demand)
                        @php 
                            $focusBatch = $demand->batches->firstWhere('status', 'roasting') ?? $demand->batches->where('status', 'pending')->sortBy('batch_number')->first();
                            $remainingBatches = $demand->batches->where('status', 'pending')->where('id', '!=', $focusBatch->id ?? 0)->sortBy('batch_number');
                            $doneBatchesOfDemand = $demand->batches->where('status', 'finished')->sortByDesc('finished_at');
                        @endphp
                        <div class="card card-roast shadow mb-3" style="border-left-color: {{ $demand->sensoryProfile->color_hex ?? '#4E342E' }} !important;">
                            <div class="p-3">
                                <div class="text-center mb-3">
                                    <span class="fw-black text-uppercase d-block" style="font-size: 1.2rem; color: var(--q-coffee-ink, var(--p-brown)); line-height: 1.1;">{{ $demand->sensoryProfile->name ?? 'PADRÃO' }}</span>
                                    <div class="fw-bold text-muted small" style="font-size: 0.65rem;">{{ __('LOTE:') }} {{ $demand->lot->reference }} <span class="badge-roast-level ms-1">{{ __($demand->roast_level) }}</span></div>
                                    <div style="font-size: 0.65rem;" class="mt-1 fw-bold text-dark">
                                        <i class="bi bi-person-fill"></i> {{ $demand->mestre->name ?? 'N/A' }} | <i class="bi bi-gear-fill"></i> {{ $demand->machine->name ?? 'N/A' }}
                                    </div>
                                </div>
                                @if($demand->notes)
                                    <div class="mt-1 mb-2 p-1 bg-white border rounded" style="font-size: 0.65rem; color: var(--q-muted, #666); border-style: dashed !important;">
                                        <strong>{{ __('Nota:') }}</strong> {{ $demand->notes }}
                                    </div>
                                @endif

                                <div class="monitor-foco mb-3" @if($focusBatch && $focusBatch->notes) data-bs-toggle="tooltip" title="OBSERVAÇÃO ATUAL: {{ $focusBatch->notes }}" @endif>
                                    <div class="monitor-header">
                                        <div class="d-flex align-items-center">
                                            @if($focusBatch && $focusBatch->status == 'roasting')
                                                <span class="status-dot bg-success anim-pulse me-1"></span><span class="status-text-subtle text-success" style="font-size: 0.5rem;">{{ __('ATIVO') }}</span>
                                            @else
                                                <span class="status-dot bg-warning me-1"></span><span class="status-text-subtle" style="font-size: 0.5rem;">{{ __('AGUARDANDO') }}</span>
                                            @endif
                                            @if($focusBatch && $focusBatch->is_special_tour) <span class="special-tour-badge ms-2"><i class="bi bi-stars"></i> {{ __('Rota Especial') }}</span> @endif
                                        </div>
                                        <span class="fw-bold text-muted" style="font-size: 0.55rem;">{{ __('MONITOR') }}</span>
                                    </div>
                                    <div class="monitor-body">
                                        <div class="cycle-number-med">#{{ $focusBatch->batch_number ?? '0' }}<small>{{ __('ciclo') }}</small></div>
                                        <div class="timer-display-med timer-display" data-start="{{ ($focusBatch && $focusBatch->status == 'roasting' && $focusBatch->started_at) ? $focusBatch->started_at->timestamp : '' }}">00:00:00</div>
                                    </div>
                                    <div class="monitor-footer">
                                        <div class="tech-item text-center">
                                            <span class="tech-label">{{ __('Início') }}</span>
                                            <div class="tech-val">
                                                @if($focusBatch && $focusBatch->started_at)
                                                    {{ \App\Support\OperationalTime::local($focusBatch->started_at)->format(__('d/m/Y')) }}<br>
                                                    {{ \App\Support\OperationalTime::local($focusBatch->started_at)->format('H:i:s') }}
                                                @else --:--:-- @endif
                                            </div>
                                        </div>
                                        <div class="tech-item text-center"><span class="tech-label">{{ __('Carga') }}</span><div class="tech-val">{{ \App\Support\LocalizedNumber::format($focusBatch->weight_in ?? 0, 2) }}kg</div></div>
                                    </div>
                                </div>

                                @if($focusBatch)
                                    @include('roasting.partials.batch_actions', ['batch' => $focusBatch])
                                @endif
                                @include('roasting.partials.split_action')
                                <div class="row g-2 mt-2">
                                    <div class="col-12 col-xl-5 border-end pe-2">
                                        <span class="col-title-split">{{ __('A Fazer (') }}{{ $remainingBatches->count() }})</span>
                                        <div>
                                            @foreach($remainingBatches as $batch)
                                                <div class="border rounded p-2 mb-2 small" @if($batch->notes) data-bs-toggle="tooltip" title="{{ $batch->notes }}" @endif>
                                                    <span>
                                                        #{{ $batch->batch_number }}
                                                        @if($batch->notes) <i class="bi bi-exclamation-triangle-fill ms-1 text-warning"></i> @endif
                                                    </span>
                                                    <b>{{ \App\Support\LocalizedNumber::format($batch->weight_in, 2) }}kg</b>
                                                    @include('roasting.partials.batch_actions')
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="col-12 col-xl-7 ps-2">
                                        <span class="col-title-split">{{ __('Já Feitos (') }}{{ $doneBatchesOfDemand->count() }})</span>
                                        <div>
                                            @foreach($doneBatchesOfDemand as $batch)
                                                @php 
                                                    $bStart = \Carbon\Carbon::parse($batch->started_at);
                                                    $bEnd = \Carbon\Carbon::parse($batch->finished_at);
                                                    $diff = $bStart->diff($bEnd);
                                                    $dur = sprintf('%02d:%02d:%02d', ($diff->h + ($diff->days * 24)), $diff->i, $diff->s);
                                                @endphp
                                                <div class="batch-item-done-mini shadow-sm" style="{{ $batch->is_special_tour ? 'border: 2px solid var(--coffee-gold) !important;' : '' }}" @if($batch->notes) data-bs-toggle="tooltip" title="OBSERVAÇÃO: {{ $batch->notes }}" @endif>
                                                    <div class="d-flex justify-content-between fw-bold border-bottom mb-1 pb-1">
                                                        <span>
                                                            #{{ $batch->batch_number }} 
                                                            @if($batch->is_special_tour) <i class="bi bi-stars text-warning ms-1" title="{{ __('Rota Especial') }}"></i> @endif
                                                            @if($batch->notes) <i class="bi bi-exclamation-triangle-fill ms-1 text-warning"></i> @endif
                                                        </span>
                                                        <span class="text-success">{{ $dur }}</span>
                                                    </div>
                                                    <div class="done-time-row">
                                                        <div class="d-flex flex-column text-start">
                                                            <small style="font-size: 0.5rem;">{{ __('INÍCIO:') }}</small>
                                                            <span style="font-size: 0.55rem; font-weight: bold;">{{ \App\Support\OperationalTime::local($bStart)->format('H:i:s') }}</span>
                                                        </div>
                                                        <div class="d-flex flex-column text-end">
                                                            <small style="font-size: 0.5rem;">{{ __('FIM:') }}</small>
                                                            <span style="font-size: 0.55rem; font-weight: bold;">{{ \App\Support\OperationalTime::local($bEnd)->format('H:i:s') }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="done-weight-row">
                                                        <span class="tech-val">IN: {{ \App\Support\LocalizedNumber::format($batch->weight_in, 2) }}kg</span>
                                                        <span class="tech-val text-success">OUT: {{ \App\Support\LocalizedNumber::format($batch->weight_out, 2) }}kg</span>
                                                    </div>
                                                    @include('roasting.partials.batch_actions')
                                                </div>
                                            @endforeach
                                            @foreach($demand->batches->where('status', 'discarded') as $batch)
                                                <div class="border rounded p-2 mb-2 small">
                                                    <b>#{{ $batch->batch_number }} · {{ __('Descartado') }}</b>
                                                    @if($batch->justification)<p class="mb-0">{{ $batch->justification }}</p>@endif
                                                    @include('roasting.partials.batch_actions')
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- COLUNA 3: CONCLUÍDOS --}}
            <div class="col-md-4">
                <div class="kanban-col shadow-sm">
                    <h6 class="fw-bold mb-3 text-uppercase text-success small">{{ __('Concluído') }}</h6>
                    <div id="col-finished-{{ $machine->id }}">
                        @foreach($machineDemands->where('status', 'finished') as $demand)
                        @php 
                            $doneBatches = $demand->batches->where('status', 'finished')->sortBy('batch_number');
                            $discardedBatches = $demand->batches->where('status', 'discarded');
                            $totalIn = $doneBatches->sum('weight_in');
                            $totalOut = $doneBatches->sum('weight_out');
                            $shrinkage = $totalIn > 0 ? (($totalIn - $totalOut) / $totalIn) * 100 : 0;
                            
                            $firstStartAdj = $doneBatches->whereNotNull('started_at')->sortBy('started_at')->first()?->started_at;
                            $lastEndAdj = $doneBatches->whereNotNull('finished_at')->sortByDesc('finished_at')->first()?->finished_at;
                        @endphp
                        <div class="card card-roast shadow-sm mb-3" style="border-left-color: {{ $demand->sensoryProfile->color_hex ?? '#198754' }} !important;">
                            <button type="button" class="btn btn-sm btn-link expand-trigger text-muted" data-bs-toggle="collapse"
                                    data-bs-target="#exp_fin_{{ $demand->id }}" aria-controls="exp_fin_{{ $demand->id }}"
                                    aria-expanded="false" aria-label="{{ __('Ver ciclos') }}">
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div class="p-3">
                                <span class="fw-black text-uppercase d-block pe-4" style="font-size: 1.1rem; color: var(--q-coffee-ink, var(--p-brown)); line-height: 1.1;">{{ $demand->sensoryProfile->name ?? 'PADRÃO' }}</span>
                                <div style="font-size: 0.65rem;" class="mb-2">
                                    <i class="bi bi-person-fill"></i> {{ $demand->mestre->name ?? 'N/A' }} | <i class="bi bi-gear-fill"></i> {{ $demand->machine->name ?? 'N/A' }}
                                </div>
                                @if($firstStartAdj && $lastEndAdj)
                                @php
                                    $totalDiff = $firstStartAdj->diff($lastEndAdj);
                                    $totalDurationStr = sprintf('%02d:%02d:%02d', ($totalDiff->h + ($totalDiff->days * 24)), $totalDiff->i, $totalDiff->s);
                                @endphp
                                <div class="mb-2 p-2 bg-light border rounded shadow-xs text-center">
                                    <small class="tech-label">{{ __('Intervalo da Demanda') }}</small>
                                    <div class="d-flex justify-content-between mt-1" style="font-size: 0.65rem; font-weight: bold; color: var(--q-ink, #555);">
                                        <span>{{ \App\Support\OperationalTime::local($firstStartAdj)->format(__('d/m/Y')) }}<br>{{ \App\Support\OperationalTime::local($firstStartAdj)->format('H:i:s') }}</span>
                                        <span class="align-self-center">➔</span>
                                        <span>{{ \App\Support\OperationalTime::local($lastEndAdj)->format(__('d/m/Y')) }}<br>{{ \App\Support\OperationalTime::local($lastEndAdj)->format('H:i:s') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2 border-top pt-1" style="font-size: 0.65rem; font-weight: 900; color: var(--q-coffee-ink, var(--p-brown));">
                                        <span><i class="bi bi-hourglass-split me-1"></i> {{ __('Duração Total:') }}</span>
                                        <span>{{ $totalDurationStr }}</span>
                                    </div>
                                </div>
                                @endif
                                @if($discardedBatches->isNotEmpty())
                                    <p class="small text-danger mb-2">{{ __('Ciclos descartados: :count', ['count' => $discardedBatches->count()]) }}</p>
                                @endif
                                <div class="row text-center g-0 bg-white border rounded py-2 shadow-sm mb-2">
                                    <div class="col-4 border-end"><span class="tech-label">{{ __('Peso Inicial') }}</span><span class="tech-val">{{ \App\Support\LocalizedNumber::format($totalIn, 2) }}kg</span></div>
                                    <div class="col-4 border-end"><span class="tech-label text-success">{{ __('Peso Final') }}</span><span class="tech-val text-success">{{ \App\Support\LocalizedNumber::format($totalOut, 2) }}kg</span></div>
                                    <div class="col-4"><span class="tech-label text-danger">{{ __('Quebra') }}</span><span class="shrink-text">{{ \App\Support\LocalizedNumber::format($shrinkage, 2) }}%</span></div>
                                </div>
                            </div>
                                @if($demand->notes)
                                    <div class="mb-2 p-1 border-start border-secondary" style="font-size: 0.65rem; color: var(--q-muted, #777); background: var(--q-surface, #fdfdfd);">
                                        <strong>{{ __('Obs:') }}</strong> {{ $demand->notes }}
                                    </div>
                                @endif

                            <div class="collapse bg-light p-2 border-top" id="exp_fin_{{ $demand->id }}">
                                @foreach($doneBatches as $batch)
                                @php
                                    $batchShrinkage = $batch->weight_in > 0 ? (($batch->weight_in - $batch->weight_out) / $batch->weight_in) * 100 : 0;
                                    $bS = \Carbon\Carbon::parse($batch->started_at);
                                    $bE = \Carbon\Carbon::parse($batch->finished_at);
                                    $bDiff = $bS->diff($bE);
                                    $bDuration = sprintf('%02d:%02d:%02d', $bDiff->h, $bDiff->i, $bDiff->s);
                                @endphp
                                <div class="batch-detail-card mb-2 bg-white p-2 border rounded shadow-xs" style="{{ $batch->is_special_tour ? 'border: 2px solid var(--coffee-gold) !important;' : '' }}" @if($batch->notes) data-bs-toggle="tooltip" title="OBSERVAÇÃO: {{ $batch->notes }}" @endif>
                                    <div class="d-flex justify-content-between fw-bold mb-1 small border-bottom pb-1">
                                        <span>
                                            #{{ $batch->batch_number }} 
                                            @if($batch->is_special_tour) <i class="bi bi-stars text-warning ms-1" title="{{ __('Rota Especial') }}"></i> @endif
                                            @if($batch->notes) <i class="bi bi-exclamation-triangle-fill ms-1 text-warning"></i> @endif
                                        </span>
                                        <span class="text-success" style="font-size: 0.6rem;"><i class="bi bi-stopwatch me-1"></i>{{ $bDuration }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-1 text-center" style="font-size: 0.6rem; color: var(--q-muted, #777);">
                                        <div>{{ \App\Support\OperationalTime::local($bS)->format('H:i:s') }}</div>
                                        <div>➔</div>
                                        <div>{{ \App\Support\OperationalTime::local($bE)->format('H:i:s') }}</div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2 border-top pt-1" style="font-size: 0.65rem;">
                                        <span><b>{{ __('Inicial:') }}</b> {{ \App\Support\LocalizedNumber::format($batch->weight_in, 2) }}kg</span>
                                        <span><b>{{ __('Final:') }}</b> {{ \App\Support\LocalizedNumber::format($batch->weight_out, 2) }}kg</span>
                                        <span class="text-danger"><b>-{{ \App\Support\LocalizedNumber::format($batchShrinkage, 2) }}%</b></span>
                                    </div>
                                    @include('roasting.partials.batch_actions')
                                </div>
                                @endforeach
                                @foreach($discardedBatches as $batch)
                                    <div class="border rounded p-2 mb-2 small">
                                        <b>#{{ $batch->batch_number }} · {{ __('Descartado') }}</b>
                                        @if($batch->justification)<p class="mb-0">{{ $batch->justification }}</p>@endif
                                        @include('roasting.partials.batch_actions')
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endforeach
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const machines = [...document.querySelectorAll('.btn-machine-select')];
        if (!machines.length) return;

        const chartCanvas = document.getElementById('roastChart');
        const chartMessage = document.getElementById('roastChartMessage');
        const period = document.getElementById('roastChartPeriod');
        const viewport = document.querySelector('.machine-track-wrapper');
        const clean = document.getElementById('roastCleanButton');
        const boardError = document.getElementById('roastBoardError');
        let selected;
        let chart;
        let statsRequest;

        const offset = {{ now()->timestamp }} - Math.floor(Date.now() / 1000);
        const updateTimers = () => {
            document.querySelectorAll('.timer-display[data-start]:not([data-start=""])').forEach(timer => {
                const seconds = Math.max(0, Math.floor(Date.now() / 1000) + offset - Number(timer.dataset.start));
                timer.textContent = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
                    .map(value => String(value).padStart(2, '0')).join(':');
            });
        };
        updateTimers();
        setInterval(updateTimers, 1000);

        function showChartMessage(message) {
            chartMessage.textContent = message;
            chartMessage.hidden = !message;
        }

        async function loadStats() {
            statsRequest?.abort();
            const request = new AbortController();
            statsRequest = request;
            const params = new URLSearchParams({ machine_id: selected.dataset.machineId, period: period.value });
            showChartMessage(@json(__('Carregando…')));
            chartCanvas.style.visibility = 'hidden';
            try {
                const response = await fetch(@json(route('roasting.stats')) + '?' + params, { signal: request.signal });
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (request.signal.aborted) return;

                document.getElementById('kpi-global-weight').textContent = data.global_weight + ' kg';
                document.getElementById('kpi-machine-weight').textContent = data.machine_weight + ' kg';
                if (typeof Chart !== 'function') {
                    showChartMessage(@json(__('Não foi possível carregar o gráfico.')));
                    return;
                }

                const colors = getComputedStyle(document.documentElement);
                const muted = colors.getPropertyValue('--q-muted').trim() || '#6c757d';
                const grid = colors.getPropertyValue('--q-border').trim() || '#ded7cf';
                const accent = colors.getPropertyValue('--q-coffee-ink').trim() || '#805b42';
                chart?.destroy();
                chart = new Chart(chartCanvas, {
                    type: 'bar',
                    data: {
                        labels: data.chart.labels,
                        datasets: [
                            { label: @json(__('Todos os torradores')), data: data.chart.global, backgroundColor: grid, borderRadius: 3 },
                            { label: selected.dataset.machineName, data: data.chart.machine, backgroundColor: accent, borderRadius: 3 },
                        ],
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false, animation: false,
                        plugins: { legend: { labels: { color: muted, boxWidth: 8, usePointStyle: true, font: { size: 10 } } } },
                        scales: {
                            x: { ticks: { color: muted, maxTicksLimit: 7 }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { color: muted, maxTicksLimit: 5 }, grid: { color: grid } },
                        },
                    },
                });
                chartCanvas.style.visibility = '';
                showChartMessage(data.chart.global.some(value => value > 0) ? '' : @json(__('Nenhuma torra concluída no período.')));
            } catch {
                if (!request.signal.aborted) showChartMessage(@json(__('Não foi possível carregar o gráfico.')));
            }
        }

        function rememberSelection() {
            const url = new URL(window.location.href);
            url.searchParams.set('machine_id', selected.dataset.machineId);
            url.searchParams.set('period', period.value);
            history.replaceState(null, '', url);
        }

        function selectMachine(button) {
            selected = button;
            const data = button.dataset;
            machines.forEach(machine => {
                const active = machine === button;
                machine.classList.toggle('active', active);
                machine.setAttribute('aria-pressed', String(active));
                document.getElementById('board-machine-' + machine.dataset.machineId).hidden = !active;
            });
            document.getElementById('kpi-machine-name').textContent = @json(__('Volume')) + ' ' + data.machineName;
            document.getElementById('clean-current').textContent = data.current;
            document.getElementById('clean-threshold').textContent = data.threshold;
            document.getElementById('clean-last').textContent = data.lastCleaning;
            if (clean) {
                clean.dataset.roastUrl = data.cleanUrl;
                clean.dataset.roastLabel = data.machineName;
            }
            const creationMachine = document.getElementById('select-machine');
            if (creationMachine) {
                creationMachine.value = data.machineId;
                creationMachine.dispatchEvent(new Event('change', { bubbles: true }));
            }

            const bounds = viewport.getBoundingClientRect();
            const item = button.getBoundingClientRect();
            if (item.left < bounds.left || item.right > bounds.right) viewport.scrollLeft += item.left - bounds.left;

            rememberSelection();
            loadStats();
        }

        machines.forEach(machine => machine.addEventListener('click', () => selectMachine(machine)));
        document.querySelectorAll('[data-machine-scroll]').forEach(button => {
            button.addEventListener('click', () => {
                viewport.scrollBy({ left: Number(button.dataset.machineScroll) * (machines[0].offsetWidth + 10), behavior: 'smooth' });
            });
        });
        period.addEventListener('change', () => {
            rememberSelection();
            loadStats();
        });
        selectMachine(machines.find(machine => machine.dataset.machineId === @json((string) ($selectedMachine?->id ?? ''))) ?? machines[0]);

        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => new bootstrap.Tooltip(element));
        if (typeof Sortable !== 'function' || !@json($canOperate)) return;

        document.querySelectorAll('.sortable-list').forEach(list => {
            let originalOrder;
            new Sortable(list, {
                handle: '.drag-handle',
                animation: 200,
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                dragClass: 'sortable-drag',
                forceFallback: true,
                fallbackTolerance: 3,
                onStart() {
                    originalOrder = this.toArray();
                    document.documentElement.classList.add('dragging-active');
                },
                async onEnd(event) {
                    document.documentElement.classList.remove('dragging-active');
                    if (event.oldIndex === event.newIndex) return;

                    this.option('disabled', true);
                    boardError.hidden = true;
                    try {
                        const order = this.toArray().map(id => ({ id }));
                        const response = await fetch(@json(route('roasting.update-order')), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                            body: JSON.stringify({ machine_id: selected.dataset.machineId, order }),
                        });
                        if (!response.ok) throw new Error();
                    } catch {
                        this.sort(originalOrder);
                        boardError.textContent = @json(__('Não foi possível atualizar a fila. Atualize a página e tente novamente.'));
                        boardError.hidden = false;
                    } finally {
                        this.option('disabled', false);
                    }
                },
            });
        });
    });
</script>

@if($canOperate && $machines->isNotEmpty())
    @include('roasting.partials.modal_create_roast_demand')
    @include('roasting.partials.modal_roast_action')
@endif
@endsection
