<div class="modal fade" id="modalAddProfile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow" style="border-radius: 15px;">
            <div class="modal-header border-0 ps-4 pt-4">
                <h5 class="modal-title fw-bold" style="color: var(--q-coffee-ink, var(--coffee-brown));">
                    <i class="bi bi-award me-2"></i>{{ __('Configurar Novo Perfil') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="{{ route('registries.cupping-profiles.store') }}" method="POST">
                @csrf
                <div class="modal-body px-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-muted">{{ __('NOME DO PROTOCOLO *') }}</label>
                            <input type="text" name="name" class="form-control bg-light border-0 py-2 fw-bold" placeholder="{{ __('Ex: Protocolo SCA Completo') }}" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-muted">{{ __('DESCRIÇÃO BREVE') }}</label>
                            <textarea name="description" class="form-control bg-light border-0" rows="2" placeholder="{{ __('Explique para que serve este perfil...') }}"></textarea>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3 border-bottom pb-2 text-primary">
                        <i class="bi bi-check2-square me-2"></i>{{ __('Atributos SCA para Avaliação') }}
                    </h6>
                    <div class="row g-3 mb-4">
                        @php
                            $fields = [
                                'eval_fragrance' => __('Fragrância/Aroma'), 'eval_flavor' => __('Sabor'),
                                'eval_aftertaste' => __('Retrogosto'), 'eval_acidity' => __('Acidez'),
                                'eval_body' => __('Corpo'), 'eval_balance' => __('Equilíbrio'),
                                'eval_uniformity' => __('Uniformidade'), 'eval_clean_cup' => __('Xícara Limpa'),
                                'eval_sweetness' => __('Doçura'), 'eval_overall' => __('Geral'),
                                'eval_defects' => __('Defeitos (Negativo)')
                            ];
                        @endphp
                        @foreach($fields as $key => $label)
                        <div class="col-md-4 col-6">
                            <div class="form-check form-switch d-flex align-items-center gap-2 h-100 p-2 border rounded attribute-panel shadow-xs">
                                <input class="form-check-input m-0 flex-shrink-0" type="checkbox" name="{{ $key }}" id="{{ $key }}" value="1" checked>
                                <label class="form-check-label small fw-medium" for="{{ $key }}">{{ $label }}</label>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <h6 class="fw-bold mb-3 border-bottom pb-2 text-success">
                        <i class="bi bi-sliders me-2"></i>{{ __('Detalhes Técnicos (Escalas Visuais)') }}
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch d-flex align-items-center gap-2 h-100 p-2 border rounded attribute-panel shadow-xs">
                                <input class="form-check-input m-0 flex-shrink-0" type="checkbox" name="show_roast_level" id="show_roast_level" value="1" checked>
                                <label class="form-check-label small fw-medium" for="show_roast_level">{{ __('Habilitar Nível de Torra') }}</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch d-flex align-items-center gap-2 h-100 p-2 border rounded attribute-panel shadow-xs">
                                <input class="form-check-input m-0 flex-shrink-0" type="checkbox" name="show_fragrance_scales" id="show_fragrance_scales" value="1" checked>
                                <label class="form-check-label small fw-medium" for="show_fragrance_scales">{{ __('Réguas de Aroma (Seco/Quebra)') }}</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch d-flex align-items-center gap-2 h-100 p-2 border rounded attribute-panel shadow-xs">
                                <input class="form-check-input m-0 flex-shrink-0" type="checkbox" name="show_intensity_scales" id="show_intensity_scales" value="1" checked>
                                <label class="form-check-label small fw-medium" for="show_intensity_scales">{{ __('Réguas de Intensidade (Acidez/Corpo)') }}</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch d-flex align-items-center gap-2 h-100 p-2 border rounded attribute-panel shadow-xs">
                                <input class="form-check-input m-0 flex-shrink-0" type="checkbox" name="show_defect_details" id="show_defect_details" value="1" checked>
                                <label class="form-check-label small fw-medium" for="show_defect_details">{{ __('Cálculo de Defeitos Detalhado') }}</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer p-4">
                    <button type="button" class="btn btn-outline-dark fw-bold px-4" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn btn-dark fw-bold px-4 shadow-sm" style="background-color: var(--coffee-brown);">
                        <i class="bi bi-save me-2"></i>{{ __('Gravar Perfil') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
