@extends('layouts.app')

@section('title', $farm->name)

@section('content')
<div class="container-fluid py-3">
    <header class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">{{ $farm->name }}</h1>
            <p class="text-muted mb-0">{{ __('Área de café (ha)') }} {{ \App\Support\LocalizedNumber::format($farm->productive_area_ha ?? 0, 2) }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-start">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('modules.show', 'farms') }}">{{ __('Trocar fazenda') }}</a>
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('registries.farm-units.index') }}">{{ __('Fazendas e Talhões') }}</a>
        </div>
    </header>
    <h2 class="h6 fw-bold">{{ __('Talhões') }}</h2>
    @include('registries.farm-units.plots', ['inModule' => true])
</div>
<style>
    #farmPlotsTable tr { scroll-margin-top: 5rem; }
    #farmPlotsTable tr:target > * { background-color: var(--q-muted-surface, var(--bs-secondary-bg)); }
</style>
@endsection
