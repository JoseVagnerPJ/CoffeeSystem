@extends('layouts.app')

@section('title', __('Visão geral'))

@push('page-dependencies')
<script defer src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@section('content')
<link rel="stylesheet" href="{{ asset('css/analytics.css') }}">
<div class="analytics-page">
    <header class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-3">
        <div>
            <h1 class="h3 fw-bold analytics-heading mb-1">{{ __('Visão geral') }}</h1>
            <p class="text-muted mb-0">{{ auth()->user()->mainCompany->name }}</p>
        </div>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.index') }}">
            <i class="bi bi-bar-chart-line me-1" aria-hidden="true"></i>{{ __('Relatórios') }}
        </a>
    </header>

    @if(!$catalog)
        <p class="analytics-panel text-muted">{{ __('Nenhum indicador disponível para seu acesso.') }}</p>
    @else
        <form class="analytics-panel mb-3" action="{{ route('inicio') }}" method="GET">
            @if($all)
                <input type="hidden" name="range" value="all">
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h6 mb-0">{{ __('Filtros do painel') }}</h2>
                <div class="d-flex flex-wrap gap-1">
                    @foreach($presets as $label => $preset)
                        @php
                            $selected = $preset === ($all ? ['range' => 'all'] : $period);
                        @endphp
                        <a class="btn btn-sm {{ $selected ? 'btn-dark' : 'btn-outline-secondary' }}"
                           @if($selected) aria-current="true" @endif href="{{ route('inicio', $preset + $profile) }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="row g-2 align-items-end">
                <div class="col-sm">
                    <label for="dash-start" class="form-label small">{{ __('Data inicial') }}</label>
                    <input type="date" id="dash-start" class="form-control form-control-sm" name="start_date" value="{{ $period['start_date'] ?? '' }}" @unless($all) required @endunless>
                </div>
                <div class="col-sm">
                    <label for="dash-end" class="form-label small">{{ __('Data final') }}</label>
                    <input type="date" id="dash-end" class="form-control form-control-sm" name="end_date" value="{{ $period['end_date'] ?? '' }}" @unless($all) required @endunless>
                </div>
                @if($profiles->isNotEmpty())
                    <div class="col-sm">
                        <label for="dash-profile" class="form-label small">{{ __('Perfil Sensorial') }}</label>
                        <select id="dash-profile" name="profile_id" class="form-select form-select-sm">
                            <option value="">{{ __('Todos os Perfis') }}</option>
                            @foreach($profiles as $id => $name)
                                <option value="{{ $id }}" @selected((string) $profileId === (string) $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-sm-auto">
                    <button class="btn btn-sm btn-dark" type="submit">{{ __('Aplicar Filtros') }}</button>
                </div>
            </div>
        </form>

        <div class="analytics-metrics mb-3">
            @isset($catalog['stock'])
                @include('dashboard.metric', [
                    'label' => __('Saldo atual de café verde'),
                    'value' => \App\Support\LocalizedNumber::format($stock->sum('total_kg'), 1) . ' kg',
                    'detail' => __(':count sacas com saldo', ['count' => \App\Support\LocalizedNumber::format($stock->sum('total_sacas'), 0)]),
                    'parameters' => ['type' => 'stock'] + $profile,
                ])
                @include('dashboard.metric', [
                    'label' => __('Saídas registradas'),
                    'value' => \App\Support\LocalizedNumber::format($charts['movements']['totals']['out'], 1) . ' kg',
                    'detail' => __('No período selecionado'),
                    'parameters' => ['type' => 'movements', 'status' => 'out'] + $period + $profile,
                ])
            @endisset
            @isset($charts['laboratory'])
                @include('dashboard.metric', [
                    'label' => __('Mesas de prova'),
                    'value' => \App\Support\LocalizedNumber::format($charts['laboratory']['totals']['sessions'], 0),
                    'detail' => __(':count xícaras no período', ['count' => \App\Support\LocalizedNumber::format($charts['laboratory']['totals']['cups'], 0)]),
                    'parameters' => ['type' => 'laboratory'] + $period,
                ])
            @endisset
            @isset($charts['roasting'])
                @include('dashboard.metric', [
                    'label' => __('Café torrado'),
                    'value' => \App\Support\LocalizedNumber::format($charts['roasting']['totals']['weight'], 1) . ' kg',
                    'detail' => __('Peso final dos ciclos concluídos'),
                    'parameters' => ['type' => 'roasting', 'status' => 'finished'] + $period + $profile,
                ])
            @endisset
        </div>

        <div class="analytics-grid">
            @isset($catalog['stock'])
                <section class="analytics-panel">
                    @include('dashboard.panel-header', [
                        'heading' => __('Mapa de Estoque por Perfil (Total KG)'),
                        'parameters' => ['type' => 'stock'] + $profile,
                    ])
                    <p class="small text-muted">{{ __('O saldo atual independe do período selecionado.') }}</p>
                    @if($stock->isNotEmpty())
                        <div class="analytics-chart"><canvas data-company-chart="stock" role="img" aria-label="{{ __('Mapa de Estoque por Perfil (Total KG)') }}"></canvas></div>
                        <ul class="list-unstyled d-flex flex-wrap gap-2 mt-3 mb-0 small">
                            @foreach($stock as $item)
                                <li class="analytics-chip">
                                    <i class="bi bi-square-fill me-1" style="color: {{ $item->sensoryProfile?->color_hex ?: '#6c757d' }}" aria-hidden="true"></i>
                                    @if($item->sensoryProfile)
                                        <a class="text-reset" href="{{ route('reports.index', ['type' => 'stock', 'profile_id' => $item->sensory_profile_id]) }}">{{ $item->sensoryProfile->name }}</a>
                                    @else
                                        {{ __('Sem Perfil') }}
                                    @endif
                                    <strong>{{ \App\Support\LocalizedNumber::format($item->total_kg, 1) }} kg</strong>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="analytics-chart-note text-muted mb-0">{{ __('Não existem dados a exibir') }}</p>
                    @endif
                </section>
            @endisset
            @foreach($charts as $type => $chart)
                @php
                    $heading = match ($type) {
                        'movements' => __('Movimentações de estoque'),
                        'laboratory' => __('Produtividade do laboratório'),
                        'roasting' => __('Volume de torra'),
                    };
                    $parameters = ['type' => $type] + $period + match ($type) {
                        'laboratory' => [],
                        'roasting' => ['status' => 'finished'] + $profile,
                        default => $profile,
                    };
                @endphp
                <section class="analytics-panel">
                    @include('dashboard.panel-header', ['heading' => $heading, 'parameters' => $parameters])
                    @if($chart['labels'])
                        <div class="analytics-chart"><canvas data-company-chart="{{ $type }}" role="img" aria-label="{{ $heading }}"></canvas></div>
                        <details class="analytics-filters small mt-2">
                            <summary>{{ __('Ver dados do gráfico') }}</summary>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead><tr><th scope="col">{{ __('Período') }}</th>@foreach($chart['series'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                                    <tbody>
                                        @foreach($chart['labels'] as $i => $label)
                                            <tr>
                                                <th scope="row">{{ $label }}</th>
                                                @foreach($chart['values'] as $points)
                                                    <td>{{ \App\Support\LocalizedNumber::format($points[$i], $type === 'laboratory' ? 0 : 1) }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @else
                        <p class="analytics-chart-note text-muted mb-0">{{ __('Sem dados no período selecionado.') }}</p>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;

        const attributes = getComputedStyle(document.documentElement);
        Chart.defaults.color = attributes.getPropertyValue('--bs-body-color').trim();
        Chart.defaults.borderColor = attributes.getPropertyValue('--bs-border-color').trim();
        Chart.defaults.locale = document.documentElement.lang;
        const accent = attributes.getPropertyValue('--q-coffee-accent').trim() || '#a37d50';
        const options = {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            scales: { y: { beginAtZero: true } }
        };
        const stockCanvas = document.querySelector('[data-company-chart="stock"]');
        if (stockCanvas) {
            new Chart(stockCanvas, {
                type: 'bar',
                data: {
                    labels: {{ \Illuminate\Support\Js::from($stock->map(fn ($item) => $item->sensoryProfile?->name ?? __('Sem Perfil'))) }},
                    datasets: [{
                        label: 'kg',
                        data: {{ \Illuminate\Support\Js::from($stock->pluck('total_kg')) }},
                        backgroundColor: {{ \Illuminate\Support\Js::from($stock->map(fn ($item) => $item->sensoryProfile?->color_hex ?: '#6c757d')) }},
                        borderRadius: 5,
                        minBarLength: 3
                    }]
                },
                options: { ...options, plugins: { legend: { display: false } }, scales: { ...options.scales, x: { display: false } } }
            });
        }
        const charts = {{ \Illuminate\Support\Js::from($charts) }};
        for (const canvas of document.querySelectorAll('[data-company-chart]:not([data-company-chart="stock"])')) {
            const type = canvas.dataset.companyChart;
            const chart = charts[type];
            const datasets = Object.entries(chart.series).map(([key, label], index) => ({
                label,
                data: chart.values[key],
                borderColor: index ? '#438e8a' : accent,
                backgroundColor: index ? '#438e8a' : accent,
                borderRadius: 3,
                tension: 0.2
            }));
            new Chart(canvas, { type: type === 'laboratory' ? 'line' : 'bar', data: { labels: chart.labels, datasets }, options });
        }
    });
</script>
@endpush
