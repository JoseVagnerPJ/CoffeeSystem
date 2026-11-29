@extends('layouts.app')

@section('title', __('Fazendas'))

@section('content')
<link rel="stylesheet" href="{{ asset('css/registry-cards.css') }}">
<div class="container-fluid py-3">
    <h1 class="h4 fw-bold mb-3">{{ __('Selecione uma fazenda') }}</h1>
    <div class="row g-3">
        @forelse($farms as $farm)
            @php
                $benefit = match ($farm->has_processing) {
                    true => __('Benefício no local'),
                    false => __('Sem benefício no local'),
                    null => __('Benefício não informado'),
                };
            @endphp
            <div class="col-md-6 col-xl-4">
                <a href="{{ route('modules.farms.show', $farm->id) }}" class="card card-modulo shadow-sm p-4 text-decoration-none text-center h-100">
                    <div class="d-flex justify-content-center">
                        <div class="icon-box"><i class="bi bi-tree fs-1" aria-hidden="true"></i></div>
                    </div>
                    <h2 class="h5 fw-bold text-dark text-break">{{ $farm->name }}</h2>
                    <small class="text-muted">
                        {{ __('Área total (ha)') }} {{ $farm->total_area_ha === null ? '—' : \App\Support\LocalizedNumber::format($farm->total_area_ha, 2) }}
                        · {{ trans_choice('{1} :count talhão|[0,*] :count talhões', $farm->plots_count) }}
                    </small>
                    <small class="text-muted mt-2">
                        <i class="bi {{ $farm->has_processing ? 'bi-sun-fill' : 'bi-sun' }} me-1" aria-hidden="true"></i>{{ $benefit }}
                    </small>
                </a>
            </div>
        @empty
            <div class="col">
                <p class="text-muted">{{ __('Nenhuma fazenda cadastrada.') }}</p>
                <a class="btn btn-outline-secondary" href="{{ route('registries.farm-units.index') }}">{{ __('Fazendas e Talhões') }}</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
