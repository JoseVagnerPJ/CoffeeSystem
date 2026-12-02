<div class="modal fade" id="modalViewProfile{{ $profile->id }}" tabindex="-1" aria-hidden="true" aria-labelledby="modalViewProfileTitle{{ $profile->id }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
            <div class="modal-header border-0 ps-4 pt-4">
                <h5 class="modal-title fw-bold" id="modalViewProfileTitle{{ $profile->id }}" style="color: var(--q-coffee-ink, var(--coffee-brown));">
                    <i class="bi bi-search me-2"></i>{{ __('Detalhes do Protocolo') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <div class="modal-body px-4">
                <div class="mb-4">
                    <h6 class="text-uppercase small fw-bold text-muted mb-1">{{ __('Nome do Perfil') }}</h6>
                    <p class="h5 fw-bold text-dark">{{ $profile->name }}</p>
                    @if($profile->description)
                        <p class="text-muted small mb-0">{{ $profile->description }}</p>
                    @endif
                </div>

                @if($profile->isQuick())
                    <p class="mb-0">{{ __('Registre uma nota geral, a classificação da bebida e a quantidade de xícaras afetadas. O protocolo SCA pode ser preenchido por lote.') }}</p>
                @else
                @if($profile->isSensory())
                    <p class="mb-3">{{ __('Registre notas e descritores por atributo. A roda de sabores destaca os descritores encontrados no lote.') }}</p>
                @endif
                <div class="row g-3">
                    {{-- Coluna Atributos SCA --}}
                    <div class="col-md-12">
                        <h6 class="fw-bold mb-3 border-bottom pb-2 text-primary small">
                            <i class="bi bi-check2-square me-2"></i>{{ __('Atributos Ativos') }}
                        </h6>
                        <div class="d-flex flex-wrap gap-2">
                            @php
                                $fields = [
                                    'eval_fragrance' => __('Aroma'), 'eval_flavor' => __('Sabor'),
                                    'eval_aftertaste' => __('Retrogosto'), 'eval_acidity' => __('Acidez'),
                                    'eval_body' => __('Corpo'), 'eval_balance' => __('Equilíbrio'),
                                    'eval_uniformity' => __('Uniformidade'), 'eval_clean_cup' => __('Xícara Limpa'),
                                    'eval_sweetness' => __('Doçura'), 'eval_overall' => __('Geral'),
                                    'eval_defects' => __('Defeitos')
                                ];
                            @endphp

                            @foreach($fields as $key => $label)
                                <div class="badge {{ $profile->$key ? 'bg-success-subtle text-success border-success' : 'attribute-panel text-muted border-secondary-subtle' }} border px-3 py-2 fw-medium" style="font-size: 0.75rem;">
                                    <i class="bi {{ $profile->$key ? 'bi-check-lg' : 'bi-x' }} me-1"></i>
                                    {{ $label }}
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Coluna Configurações Técnicas --}}
                    <div class="col-md-12 mt-4">
                        <h6 class="fw-bold mb-3 border-bottom pb-2 text-success small">
                            <i class="bi bi-sliders me-2"></i>{{ __('Configurações de Escala') }}
                        </h6>
                        <ul class="attribute-panel list-group list-group-flush rounded-3 small px-3">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                                {{ __('Nível de Torra') }}
                                <i class="bi {{ $profile->show_roast_level ? 'bi-toggle-on text-success fs-5' : 'bi-toggle-off text-muted fs-5' }}"></i>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                                {{ __('Réguas de Aroma (Seco/Quebra)') }}
                                <i class="bi {{ $profile->show_fragrance_scales ? 'bi-toggle-on text-success fs-5' : 'bi-toggle-off text-muted fs-5' }}"></i>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                                {{ __('Intensidade de Acidez/Corpo') }}
                                <i class="bi {{ $profile->show_intensity_scales ? 'bi-toggle-on text-success fs-5' : 'bi-toggle-off text-muted fs-5' }}"></i>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                                {{ __('Detalhamento de Defeitos') }}
                                <i class="bi {{ $profile->show_defect_details ? 'bi-toggle-on text-success fs-5' : 'bi-toggle-off text-muted fs-5' }}"></i>
                            </li>
                        </ul>
                    </div>
                </div>
                @endif
            </div>

            <div class="modal-footer border-0 p-4">
                <button type="button" class="btn btn-secondary fw-bold w-100 py-2" style="border-radius: 10px;" data-bs-dismiss="modal">{{ __('Fechar Visualização') }}</button>
            </div>
        </div>
    </div>
</div>
