@php
    $cupItem = $cupItem ?? null;
    $internalTasters = $internalTasters ?? $evaluations->whereNotNull('user_id')->groupBy('user_id');
    $visitorEvaluations = $evaluations->whereNull('user_id');
    $exportableVisitors = collect();
    if ($visitorEvaluations->isNotEmpty()) {
        $visitorIds = $visitorEvaluations->pluck('cupping_visitor_id')->filter();
        $legacyVisitorCpfs = $visitorEvaluations->whereNull('cupping_visitor_id')->pluck('visitor_cpf')->filter();
        $exportableVisitors = $session->visitors->filter(fn ($visitor) =>
            $visitorIds->contains($visitor->id) || $legacyVisitorCpfs->contains($visitor->cpf)
        );
    }
@endphp

<div class="card border-primary mb-4" style="border-radius: 12px; background-color: var(--q-info-surface, #f0f7ff);">
    <div class="card-body">
        <h6 class="fw-bold small text-uppercase mb-3 text-primary">
            <i class="bi bi-file-pdf-fill me-1" aria-hidden="true"></i>
            {{ $cupItem ? __('Ficha SCA da xícara') : __('Exportar Relatório de Prova') }}
        </h6>

        @if($internalTasters->isNotEmpty() || $exportableVisitors->isNotEmpty())
            <form class="row g-2" action="{{ route('laboratory.cupping-pdf', $session->id, false) }}" method="GET" target="_blank" rel="noopener">
                @if($cupItem)
                    <input type="hidden" name="cupping_item_id" value="{{ $cupItem->id }}">
                @endif
                <div class="col-md-8">
                    <select name="target" class="form-select border-primary" required aria-label="{{ __('Provador') }}">
                        <option value="" disabled selected hidden>{{ __('Selecione um provador...') }}</option>

                        @if($internalTasters->isNotEmpty())
                            <optgroup label="{{ __('Provadores Internos') }}">
                                @foreach($internalTasters as $userId => $evals)
                                    <option value="user_{{ $userId }}">{{ $evals->first()->user->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif

                        @if($exportableVisitors->isNotEmpty())
                            <optgroup label="{{ __('Visitantes') }}">
                                @foreach($exportableVisitors as $visitor)
                                    <option value="visitor_{{ $visitor->id }}">{{ $visitor->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" name="format" value="sca" class="btn btn-primary w-100 fw-bold">
                        <i class="bi {{ $cupItem ? 'bi-printer' : 'bi-download' }} me-1" aria-hidden="true"></i>
                        @if($cupItem)
                            {{ __('Imprimir ficha SCA') }}
                        @else
                            {{ __('Gerar ficha SCA') }}
                        @endif
                    </button>
                    @unless($cupItem)
                        <button type="submit" name="format" value="summary" class="btn btn-link btn-sm w-100 mt-1">
                            {{ __('Gerar PDF resumido') }}
                        </button>
                    @endunless
                </div>
            </form>
        @else
            <p class="mb-0 text-muted small">{{ $cupItem && $session->profile->isQuick()
                ? __('Nenhum protocolo SCA completo registrado para esta xícara.')
                : ($cupItem ? __('Nenhum provador avaliou esta xícara.') : __('Nenhum provador avaliou esta mesa.')) }}</p>
        @endif
    </div>
</div>
