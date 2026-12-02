@once
    <link rel="stylesheet" href="{{ asset('css/laboratory-report.css') }}">
@endonce
@php
    $reportAttributes = collect(\App\Support\CuppingReportAttributes::map());
    $score = fn ($value, $decimals) => $value === null ? '—' : \App\Support\LocalizedNumber::format($value, $decimals);
    $reportTime = fn ($value) => $value ? \App\Support\OperationalTime::local($value)->format(__('d/m/Y H:i')) : '—';
@endphp

@forelse($sessions as $session)
    @php
        $activeAttributes = $reportAttributes->filter(fn ($attribute, $key) => $session->profile?->$key);
    @endphp
    <section class="lab-report-session" data-list-report-row="{{ $session->id }}">
        <header class="lab-report-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="small fw-bold">{{ __('MESA #') }}{{ $session->id }}</span>
                <h3 class="h5 fw-bold mb-1">{{ $session->title }}</h3>
                <span class="small">{{ __('Protocolo:') }} {{ $session->profile?->name ?? '—' }} | {{ __('Provadores:') }} {{ $session->participants_count }}</span>
            </div>
            <div class="small">
                <div class="fw-bold">{{ __($session->status) }}</div>
                <dl class="mb-0">
                    <div class="d-flex flex-wrap column-gap-2">
                        <dt>{{ __('Horário de início') }}</dt>
                        <dd class="mb-0">{{ $reportTime($session->started_at) }}</dd>
                    </div>
                    <div class="d-flex flex-wrap column-gap-2">
                        <dt>{{ __('Horário de fim') }}</dt>
                        <dd class="mb-0">{{ $reportTime($session->finished_at) }}</dd>
                    </div>
                </dl>
            </div>
        </header>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 lab-report-cups">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col" class="lab-report-cup-name">{{ __('Lote / Amostra') }}</th>
                        @foreach($activeAttributes as $attr)
                            <th scope="col">{{ $attr['short'] }}</th>
                        @endforeach
                        <th scope="col">{{ $session->profile?->isQuick() ? __('Resultado rápido') : ($session->profile?->isSensory() ? __('Nota geral') : 'SCA') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($session->items->sortBy('position') as $item)
                        @php $evaluations = $item->evaluations->reject(fn ($evaluation) => $evaluation->is_invalid); @endphp
                        <tr>
                            <td>{{ $item->position }}</td>
                            <th scope="row" class="lab-report-cup-name">
                                {{ $item->nickname }}
                                <small class="d-block fw-normal text-muted">{{ $item->is_avulso ? __('Avulsa') : $item->sample?->name }}</small>
                            </th>
                            @foreach($activeAttributes as $attr)
                                <td>{{ $score($evaluations->avg($attr['field']), 1) }}</td>
                            @endforeach
                            <td class="fw-bold">
                                {{ $score($evaluations->avg('report_score'), 2) }}
                                @if($session->profile?->isQuick())
                                    <small class="d-block">{{ $evaluations->pluck('classification_summary')->filter()->unique()->implode(' / ') }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 3 + $activeAttributes->count() }}" class="text-muted">{{ __('Nenhum lote cadastrado.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@empty
    <p class="text-muted py-3">{{ __('Nenhum resultado para os filtros selecionados.') }}</p>
@endforelse
