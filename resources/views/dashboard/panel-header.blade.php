<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <h2 class="h6 fw-bold mb-0">{{ $heading }}</h2>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.index', $parameters) }}">
        {{ __('Ver relatório') }}<i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
    </a>
</div>
