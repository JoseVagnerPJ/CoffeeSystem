<div class="modal-content border-0 shadow-lg">
    <div class="modal-header bg-dark text-white py-3">
        <div class="d-flex flex-column">
            <h4 class="modal-title fw-bold">{{ __('Lote #') }}{{ $item->position }} — {{ $item->nickname }}</h4>
            <span class="opacity-75 fs-6">
                <i class="bi bi-info-circle me-1"></i>
                {{ __('Protocolo:') }} {{ $item->session->profile->name }} |
                {{ $item->is_avulso ? ($item->variety ?? __('Variedade não informada')) : (optional($item->sample)->variety ?? 'N/A') }}
            </span>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
    </div>

    <div class="modal-body p-4">
        @php
            $quick = $item->session->profile->isQuick();
            $sensory = $item->session->profile->isSensory();
            $sensoryReviews = $item->evaluations->reject->is_invalid
                ->filter(fn ($evaluation) => $sensory || $evaluation->sensory_descriptors !== null);
            $catalog = $sensory || $sensoryReviews->isNotEmpty() ? \App\Support\SensoryDescriptors::catalog() : [];
        @endphp
        @if(auth()->user()->hasPermission('lab_view') || auth()->user()->hasPermission('lab_full'))
            @include('laboratory.partials.cupping_pdf_export', [
                'session' => $item->session,
                'evaluations' => $item->evaluations,
                'cupItem' => $item,
            ])
        @endif

        @php 
            /**
             * Mapeamento Dinâmico SCA (Mesmo padrão da Index)
             */
            $scaAttributesMap = [
                'eval_fragrance' => ['label' => __('Aroma'),     'field' => 'fragrance_aroma'],
                'eval_flavor'    => ['label' => __('Sabor'),     'field' => 'flavor'],
                'eval_aftertaste'=> ['label' => __('Retrogosto'), 'field' => 'aftertaste'],
                'eval_acidity'   => ['label' => __('Acidez'),    'field' => 'acidity'],
                'eval_body'      => ['label' => __('Corpo'),     'field' => 'body'],
                'eval_balance'   => ['label' => __('Equilíbrio'), 'field' => 'balance'],
                'eval_uniformity'=> ['label' => __('Uniformid.'), 'field' => 'uniformity'],
                'eval_clean_cup' => ['label' => __('Xícara Limpa'),   'field' => 'clean_cup'],
                'eval_sweetness' => ['label' => __('Doçura'),    'field' => 'sweetness'],
                'eval_overall'   => ['label' => __('Geral'),     'field' => 'overall'],
                'eval_defects'   => ['label' => __('Defeitos'),  'field' => 'defects'],
            ];

            // Filtra apenas o que está ativo no perfil desta mesa
            $activeAttributes = collect($scaAttributesMap)->filter(function($attr, $key) use ($item) {
                return $item->session->profile->$key ?? false;
            });

            // Média Final SCA (Calculada pelo Model considerando todos os atributos ativos e defeitos)
            $finalScaAvg = $item->evaluations->avg('report_score');
        @endphp

        @if($catalog)
            @include('laboratory.partials.sensory-wheel', [
                'catalog' => $catalog,
                'reviews' => $sensoryReviews->pluck('sensory_descriptors')->all(),
            ])
        @endif

        <div class="row g-3 mb-5">
            <div class="col-md-12">
                <h6 class="fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 1px;">{{ __('Média de Desempenho (Atributos Ativos)') }}</h6>
                <div class="row row-cols-2 row-cols-md-4 row-cols-lg-6 g-2">
                    @foreach($activeAttributes as $key => $attr)
                        @php $avgVal = $item->evaluations->avg($attr['field']) ?? 0; @endphp
                        <div class="col">
                            <div class="attribute-panel d-flex flex-column border-bottom border-3 shadow-sm rounded text-center p-2 h-100" style="--bs-border-color: var(--coffee-gold);">
                                <small class="text-muted d-block text-uppercase fw-bold" style="font-size: 0.6rem;">{{ $attr['label'] }}</small>
                                <span class="h5 fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ number_format($avgVal, 2) }}</span>
                            </div>
                        </div>
                    @endforeach
                    
                    {{-- CARD DE PONTUAÇÃO FINAL --}}
                    <div class="col">
                        <div class="card border-0 shadow-sm text-center p-2 h-100 text-white" style="background: var(--coffee-brown);">
                            <small class="text-uppercase fw-bold" style="font-size: 0.6rem; color: var(--coffee-gold);">{{ $quick || $sensory ? __('Média das notas gerais') : __('Pontuação SCA') }}</small>
                            <span class="h4 fw-bold mb-0">{{ $finalScaAvg !== null ? \App\Support\LocalizedNumber::format($finalScaAvg, 2) : '—' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-lg-7">
                <h6 class="fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 1px;">{{ __('Ficha Técnica da Amostra') }}</h6>
                <div class="row g-3">
                    <div class="col-md-12">
                        <div class="attribute-panel rounded p-3 shadow-sm">
                            <small class="text-muted d-block fw-bold text-uppercase" style="font-size: 0.6rem;">{{ __('Origem / Fornecedor') }}</small>
                            <span class="fw-bold text-dark fs-5">
                                <i class="bi bi-geo-alt me-1 text-primary"></i>
                                @if($item->is_avulso)
                                    {{ __('Amostra Avulsa') }}
                                @else
                                    {{ $item->sample->origin->name ?? __('Não informado') }}
                                @endif
                            </span>
                        </div>
                    </div>
                    @php 
                        $specs = [
                            'Processo'    => $item->drying_process,
                            'Fermentação' => $item->fermentation ?: 'Natural',
                            'Altitude'    => $item->altitude ? $item->altitude . 'm' : 'N/A',
                            'Safra'       => $item->crop,
                            'Umidade'     => $item->humidity ? $item->humidity . '%' : 'N/A',
                            'Peneira'     => $item->screen
                        ];
                    @endphp
                    @foreach($specs as $label => $val)
                        <div class="col-6 col-md-4">
                            <div class="attribute-panel rounded p-3 shadow-sm h-100">
                                <small class="text-muted d-block fw-bold text-uppercase" style="font-size: 0.6rem;">{{ $label }}</small>
                                <span class="fw-bold text-dark">{{ $val ?: '—' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- OBSERVAÇÕES PRÉ-PROVA --}}
                <div class="card border-0 shadow-sm p-4 mt-3 bg-white" style="border-radius: 15px;">
                    <h6 class="fw-bold text-muted small text-uppercase mb-2">
                        <i class="bi bi-journal-text me-2"></i>{{ __('Observações do Laboratório (Pré-Prova)') }}
                    </h6>
                    <p class="mb-0 text-dark fs-6 italic">
                        "{{ $item->notes ?: __('Nenhuma observação técnica registrada para esta amostra.') }}"
                    </p>
                </div>
            </div>

            <div class="col-lg-5">
                <h6 class="fw-bold text-muted small text-uppercase mb-3" style="letter-spacing: 1px;">{{ __('Resumo Sensorial da Equipe') }}</h6>
                <div class="card border-0 shadow-sm p-4 bg-white" style="border-radius: 15px;">
                    <div class="d-flex flex-wrap gap-2">
                        @php $allTags = $item->evaluations->flatMap->tags->unique('id'); @endphp
                        @forelse($allTags as $tag)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fs-6" style="border-radius: 8px;">
                                <i class="bi bi-tag-fill me-1"></i>{{ $tag->name }}
                            </span>
                        @empty
                            <div class="text-center w-100 py-4">
                                <i class="bi bi-tags text-muted fs-2"></i>
                                <p class="text-muted small mt-2">{{ __('Nenhum descritor sensorial marcado.') }}</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-5">
            <h6 class="fw-bold text-muted small text-uppercase mb-4" style="letter-spacing: 1px;">{{ __('Relatório Detalhado por Provador') }}</h6>
            <div class="row g-4">
                @foreach($item->evaluations as $eval)
                    <div class="col-12">
                        <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 15px;">
                            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-person-circle fs-4 text-muted me-2"></i>
                                    <span class="fw-bold text-dark fs-5">{{ $eval->user ? $eval->user->name : __('Visitante / Competidor') }}</span>
                                </div>
                                @if(!$quick)
                                    <span class="badge rounded-pill px-4 py-2 fs-6" style="background: var(--coffee-brown); color: var(--coffee-gold);">
                                        {{ number_format($eval->final_score, 2) }}{{ $sensory ? '' : ' SCA' }}
                                    </span>
                                @endif
                            </div>
                            <div class="card-body bg-white pt-0">
                                @if($item->session->status === 'finalizado')
                                    @include('laboratory.partials.evaluation_revisions', ['revisions' => $eval->revisions])
                                    @if($eval->user_id === auth()->id() && !$eval->is_invalid && auth()->user()->can('use-q-taster'))
                                        <a class="btn btn-outline-primary btn-sm mb-3"
                                           href="{{ route('laboratory.q-taster.index', ['session' => $item->cupping_session_id, 'lot' => $item->id]) }}">
                                            <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('Editar minha avaliação') }}
                                        </a>
                                    @endif
                                @endif
                                @if($catalog && !$eval->is_invalid && $eval->sensory_descriptors)
                                    <details class="mt-3">
                                        <summary class="fw-semibold text-primary mb-2">{{ __('Roda do provador') }}</summary>
                                        @include('laboratory.partials.sensory-wheel', [
                                            'catalog' => $catalog,
                                            'reviews' => [$eval->sensory_descriptors],
                                        ])
                                        <dl class="small">
                                            @foreach($eval->sensory_descriptors as $field => $notes)
                                                @php $options = array_merge(...array_values(\App\Support\SensoryDescriptors::groupsFor($catalog, $field))); @endphp
                                                <dt>{{ $catalog['attributes'][$field]['label'] }}</dt>
                                                <dd>{{ implode(', ', array_intersect_key($options, array_flip($notes))) }}</dd>
                                            @endforeach
                                        </dl>
                                    </details>
                                @endif
                                <div class="row align-items-start">
                                    <div class="col-md-6">
                                        @if($quick)
                                            <dl class="mb-3">
                                                @if($eval->quick_score !== null)
                                                    <dt>{{ __('Nota geral') }}</dt><dd>{{ \App\Support\LocalizedNumber::format($eval->quick_score, 2) }}</dd>
                                                @endif
                                                @if($eval->classification_summary)
                                                    <dt>{{ __('Classificação da bebida') }}</dt><dd>{{ $eval->classification_summary }}</dd>
                                                @endif
                                                @if($eval->hasCompleteSca())
                                                    <dt>{{ __('Pontuação SCA') }}</dt><dd>{{ \App\Support\LocalizedNumber::format($eval->final_score, 2) }}</dd>
                                                @endif
                                                @if($eval->sensory_score !== null)
                                                    <dt>{{ __('Avaliação Sensorial') }}</dt><dd>{{ \App\Support\LocalizedNumber::format($eval->sensory_score, 2) }}</dd>
                                                @endif
                                            </dl>
                                        @endif
                                        @if(!$quick || $eval->sensory_score !== null)
                                        @php
                                            $reviewAttributes = $quick ? collect($scaAttributesMap)->filter(
                                                fn ($attr) => $attr['field'] === 'defects'
                                                    || in_array($attr['field'], $eval->captured_sca_fields ?? [], true)
                                            ) : $activeAttributes;
                                        @endphp
                                        <small class="text-muted fw-bold text-uppercase d-block mb-2" style="font-size: 0.6rem;">{{ __('Notas Atribuídas:') }}</small>
                                        <div class="row g-2 mb-3">
                                            @foreach($reviewAttributes as $key => $attr)
                                                <div class="col-4 col-md-3">
                                                    <div class="attribute-panel p-2 rounded border text-center h-100">
                                                        <small class="text-muted d-block fw-bold" style="font-size: 0.5rem;">{{ strtoupper($attr['label']) }}</small>
                                                        <span class="fw-bold text-primary">{{ number_format($eval->{$attr['field']}, 1) }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        @endif
                                        
                                        <small class="text-muted fw-bold text-uppercase d-block mb-2" style="font-size: 0.6rem;">{{ __('Descritores:') }}</small>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach($eval->tags as $tag)
                                                <span class="badge bg-light text-dark border border-secondary-subtle fw-normal">#{{ $tag->name }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 h-100" style="background: var(--q-surface, #fdfaf5); border-left: 4px solid var(--q-border, #e3d5ca);">
                                            <small class="d-block fw-bold text-muted text-uppercase mb-2" style="font-size: 0.55rem;">{{ __('Observações Técnicas:') }}</small>
                                            <p class="text-dark mb-0" style="font-size: 0.9rem; line-height: 1.4;">
                                                <i class="bi bi-chat-left-quote text-muted me-2"></i>
                                                {{ $eval->observations ?: __('Nenhuma observação adicional registrada.') }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<style>
    @media (min-width: 1200px) {
        .modal-xl { max-width: 1100px; }
    }
    .italic { font-style: italic; }
</style>
