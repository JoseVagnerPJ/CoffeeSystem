@extends('layouts.app')

@section('title', __('Relatórios'))

@section('content')
<link rel="stylesheet" href="{{ asset('css/analytics.css') }}">
<div class="analytics-page">
    <header class="mb-3">
        <h1 class="h3 fw-bold analytics-heading mb-1">{{ __('Relatórios') }}</h1>
        <p class="text-muted mb-0">{{ __('Escolha um relatório, refine os resultados e exporte a consulta.') }}</p>
    </header>

    @if(!$catalog)
        <p class="analytics-panel text-muted mb-0">{{ __('Nenhum relatório disponível para seu acesso.') }}</p>
    @else
        <nav class="analytics-catalog mb-3" aria-label="{{ __('Tipos de relatório') }}">
            @foreach($catalog as $key => [$name, $description, $icon])
                <a class="analytics-panel analytics-catalog-link"
                   href="{{ route('reports.index', ['type' => $key]) }}"
                   @if(($type ?? null) === $key) aria-current="page" @endif>
                    <i class="bi {{ $icon }} analytics-heading fs-5" aria-hidden="true"></i>
                    <strong>{{ $name }}</strong>
                    <span class="small text-muted">{{ $description }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    @isset($type)
        <form action="{{ route('reports.index') }}" method="GET" class="analytics-panel mb-3">
            <input type="hidden" name="type" value="{{ $type }}">
            @if($detailed)
                <input type="hidden" name="layout" value="detail">
            @endif
            <h2 class="h5 mb-3">{{ $catalog[$type][0] }}</h2>
            @if($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="row g-3 mb-3">
                @foreach(array_slice($fields, 0, 4, true) as $key => $field)
                    @include('reports.field')
                @endforeach
            </div>
            <details class="analytics-filters mb-3" @if(array_intersect_key($filters, array_slice($fields, 4, null, true))) open @endif>
                <summary class="fw-semibold">{{ __('Filtros Avançados') }}</summary>
                <div class="row g-3">
                    @foreach(array_slice($fields, 4, null, true) as $key => $field)
                        @include('reports.field')
                    @endforeach
                </div>
            </details>
            <div class="d-flex flex-wrap align-items-end gap-2">
                <div>
                    <label for="report-sort" class="form-label small">{{ __('Ordem por data') }}</label>
                    <select class="form-select form-select-sm" id="report-sort" name="sort">
                        <option value="newest">{{ __('Mais recentes primeiro') }}</option>
                        <option value="oldest" @selected(($parameters['sort'] ?? null) === 'oldest')>{{ __('Mais antigos primeiro') }}</option>
                    </select>
                </div>
                <button class="btn btn-sm btn-dark" type="submit"><i class="bi bi-funnel me-1" aria-hidden="true"></i>{{ __('Aplicar Filtros') }}</button>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.index', \Illuminate\Support\Arr::only($parameters, ['type', 'layout'])) }}">{{ __('Limpar') }}</a>
            </div>
        </form>

        <section class="analytics-panel">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h6 mb-0">{{ __('Resultados') }} <span class="text-muted">({{ \App\Support\LocalizedNumber::format($rows->total(), 0) }})</span></h2>
                <div class="d-flex flex-wrap gap-2">
                    @if($type === 'laboratory')
                        <nav class="btn-group" aria-label="{{ __('Formato do relatório') }}">
                            <a class="btn btn-sm {{ $detailed ? 'btn-outline-secondary' : 'btn-dark' }}"
                               href="{{ route('reports.index', \Illuminate\Support\Arr::except($parameters, ['layout'])) }}"
                               @unless($detailed) aria-current="true" @endunless>{{ __('Resumo das mesas') }}</a>
                            <a class="btn btn-sm {{ $detailed ? 'btn-dark' : 'btn-outline-secondary' }}"
                               href="{{ route('reports.index', $parameters + ['layout' => 'detail']) }}"
                               @if($detailed) aria-current="true" @endif>{{ __('Detalhado por xícara') }}</a>
                        </nav>
                    @endif
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.index', \Illuminate\Support\Arr::except($parameters, ['layout']) + ['output' => 'csv']) }}">
                        <i class="bi bi-download me-1" aria-hidden="true"></i>{{ $detailed ? __('Baixar CSV do resumo') : __('Baixar CSV') }}
                    </a>
                    <a class="btn btn-sm btn-dark" id="report-print" href="{{ route('reports.index', $parameters + ['output' => 'print'], false) }}">
                        <i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('Imprimir') }}
                    </a>
                </div>
            </div>
            @if($filterSummary)
                <div class="d-flex flex-wrap gap-2 mb-3 small" aria-label="{{ __('Filtros aplicados') }}">
                    @foreach($filterSummary as $label => $value)
                        <span class="analytics-chip"><strong>{{ $label }}</strong> {{ $value }}</span>
                    @endforeach
                </div>
            @endif
            @if($detailed)
                @include('laboratory.partials.report-tables')
            @else
                @include('reports.result-table', ['records' => $rows])
            @endif
            {{ $rows->links('pagination::bootstrap-4') }}
        </section>
    @endisset
</div>
@endsection

@isset($type)
    @push('scripts')
        <script>
            const reportPrint = document.getElementById('report-print');
            let reportFrame;
            reportPrint.addEventListener('click', event => {
                event.preventDefault();
                reportFrame?.remove();

                const frame = document.createElement('iframe');
                reportFrame = frame;
                frame.className = 'analytics-print-frame';
                frame.title = reportPrint.textContent.trim();
                frame.tabIndex = -1;
                frame.setAttribute('aria-hidden', 'true');
                frame.src = reportPrint.href;
                frame.addEventListener('load', () => {
                    if (frame.contentDocument?.querySelector('.print-sheet')) {
                        frame.contentWindow.print();
                    } else {
                        window.location.assign(reportPrint.href);
                    }
                }, { once: true });
                document.body.append(frame);
            });
        </script>
    @endpush
@endisset
