@extends('layouts.app')

@section('title', $catalog[$type][0])

@section('content')
<link rel="stylesheet" href="{{ asset('css/analytics.css') }}">
@include('reports.print-styles')
<div class="analytics-page">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3 no-print">
        <a class="btn btn-outline-secondary" href="{{ route('reports.index', $parameters) }}">{{ __('Voltar ao relatório') }}</a>
        <button type="button" class="btn btn-dark" onclick="window.print()"><i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('Imprimir') }}</button>
    </div>
    <article class="analytics-panel print-sheet">
        @include('reports.print-header', ['reportTitle' => $detailed ? __('Laudo Técnico de Qualidade') : $catalog[$type][0]])
        @include('reports.print-filters', ['tableId' => 'centralReport', 'reportFilters' => $filterSummary])
        @if($detailed)
            @include('laboratory.partials.report-tables')
        @else
            @include('reports.result-table', ['records' => $printRows])
        @endif
    </article>
</div>
<style>
    @media print {
        .analytics-page { max-width: none; padding: 0; }
        .analytics-table th { white-space: normal; }
    }
</style>
@endsection

@push('scripts')
<script>
    if (window.parent === window) {
        window.addEventListener('load', () => window.print(), { once: true });
    }
</script>
@endpush
