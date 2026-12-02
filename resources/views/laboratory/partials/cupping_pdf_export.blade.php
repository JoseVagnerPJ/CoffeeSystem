@if(!$session->profile->isSensory())
@php
    $cupItem = $cupItem ?? null;
    $quickSession = !$cupItem && $session->profile->isQuick();
    $targets = $quickSession ? [] : \App\Support\CuppingPdfProtocols::targets($session, $evaluations);
    $ownTarget = 'user_' . auth()->id();
    $protocols = \App\Support\CuppingPdfProtocols::options();
@endphp

<div class="card border-primary mb-4" style="border-radius: 12px; background-color: var(--q-info-surface, #f0f7ff);">
    <div class="card-body">
        <h6 class="fw-bold small text-uppercase mb-3 text-primary">
            <i class="bi bi-file-pdf-fill me-1" aria-hidden="true"></i>
            {{ $cupItem ? __('Exportar protocolo do lote') : __('Exportar Relatório de Prova') }}
        </h6>

        <p class="small mb-3">
            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
            {{ $quickSession
                ? __('Em mesas de Avaliação Rápida, preencha o Protocolo SCA Completo e exporte a ficha nos detalhes do lote.')
                : __('O PDF inclui apenas os lotes avaliados no protocolo pelo provador selecionado.') }}
        </p>

        @if($targets)
            <form class="row g-2" action="{{ route('laboratory.cupping-pdf', $session->id, false) }}" method="GET" target="_blank" rel="noopener">
                @if($cupItem)
                    <input type="hidden" name="cupping_item_id" value="{{ $cupItem->id }}">
                @endif
                <div class="col-md-4">
                    <label class="form-label w-100 mb-0">{{ __('Provador') }}
                        <select name="target" class="form-select border-primary mt-1" required>
                            <option value="" disabled @if(!isset($targets[$ownTarget])) selected @endif hidden>{{ __('Selecione um provador...') }}</option>
                            @foreach($targets as $target => $name)
                                <option @if($target === $ownTarget) selected @endif value="{{ $target }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="col-md-4">
                    <label class="form-label w-100 mb-0">{{ __('Protocolo') }}
                        <select name="protocol" class="form-select border-primary mt-1" required>
                            @foreach($protocols as $key => $name)
                                <option value="{{ $key }}" @if($key === \App\Support\CuppingPdfProtocols::DEFAULT) selected @endif>{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="col-md-4 align-self-end">
                    <button type="submit" class="btn btn-primary w-100 fw-bold">
                        <i class="bi {{ $cupItem ? 'bi-printer' : 'bi-download' }} me-1" aria-hidden="true"></i>
                        @if($cupItem)
                            {{ __('Imprimir ficha SCA') }}
                        @else
                            {{ __('Gerar ficha SCA') }}
                        @endif
                    </button>
                </div>
            </form>
        @elseif(!$quickSession)
            <p class="mb-0 text-muted small">{{ $cupItem
                ? __('Nenhum protocolo SCA completo registrado para este lote.')
                : __('Nenhum lote avaliado no Protocolo SCA Completo nesta mesa.') }}</p>
        @endif
    </div>
</div>
@endif
