<header class="d-flex justify-content-between align-items-end mb-3 border-bottom pb-2">
    <div>
        <h2 class="h4 fw-bold mb-0">{{ $reportTitle }}</h2>
        <p class="mb-0 text-muted small">{{ __('Relatório gerado em:') }} <time data-report-clock>{{ \App\Support\OperationalTime::now()->format(__('d/m/Y H:i')) }}</time></p>
    </div>
    <strong class="ms-3 text-end">{{ auth()->user()->mainCompany->name }}</strong>
</header>
