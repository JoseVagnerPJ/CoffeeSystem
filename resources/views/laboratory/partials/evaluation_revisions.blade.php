@if($revisions->isNotEmpty())
    <details class="attribute-panel rounded border p-3 mb-3" data-evaluation-history>
        <summary class="fw-semibold text-primary">{{ __('Avaliação editada · Ver histórico') }}</summary>
        @foreach($revisions as $revision)
            <dl class="row g-2 mb-0 mt-2">
                @foreach([
                    [__('Nota anterior'), $revision->previous_scores, $revision->previous_at],
                    [__('Nova nota'), $revision->current_scores, $revision->edited_at],
                ] as [$label, $scores, $instant])
                    <div class="col-12 col-sm-6">
                        <dt>{{ $label }} · {{ $instant ? \App\Support\OperationalTime::local($instant)->format(__('d/m/Y H:i:s')) : '—' }}</dt>
                        <dd class="mb-0">
                            @if($scores['score'] !== null)
                                {{ \App\Support\LocalizedNumber::format($scores['score'], 2) }}
                            @endif
                            @if($scores['classification'])
                                {{ $scores['score'] !== null ? '·' : '' }} {{ $scores['classification'] }}
                                @if($scores['all_cups_affected'])
                                    ({{ __('Todas as xícaras') }})
                                @elseif($scores['affected_cups'] !== null)
                                    ({{ $scores['affected_cups'] }}{{ $scores['prepared_cups'] !== null ? '/' . $scores['prepared_cups'] : '' }})
                                @endif
                            @endif
                            @if($scores['sca_score'] !== null && $scores['sca_score'] !== $scores['score'])
                                <span class="d-block">{{ __('Pontuação SCA') }} · {{ \App\Support\LocalizedNumber::format($scores['sca_score'], 2) }}</span>
                            @elseif($scores['score'] === null && !$scores['classification'] && !isset($scores['sensory_score']))
                                —
                            @endif
                            @if(isset($scores['sensory_score']) && $scores['sensory_score'] !== $scores['score'])
                                <span class="d-block">{{ __('Avaliação Sensorial') }} · {{ \App\Support\LocalizedNumber::format($scores['sensory_score'], 2) }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endforeach
    </details>
@endif
