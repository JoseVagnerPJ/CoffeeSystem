<div class="modal-header border-0 p-4 text-white" style="background: linear-gradient(135deg, #2c1e12 0%, #1a120b 100%);">
    <div class="d-flex align-items-center">
        <div class="bg-white p-1 rounded-circle me-3 shadow-sm">
            <div style="width: 45px; height: 45px; border-radius: 50%; background-color: {{ $lote->sensoryProfile->color_hex ?? '#eee' }}; border: 2px solid var(--q-border, #ddd);"></div>
        </div>
        <div>
            <h5 id="stockLotModalTitle" class="fw-bold mb-0">{{ __('Ficha Técnica de Qualidade') }}</h5>
            <small class="opacity-75">#{{ str_pad($lote->id, 4, '0', STR_PAD_LEFT) }} | {{ __('Referência:') }} {{ $lote->reference }}</small>
        </div>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
</div>

<div class="modal-body p-0 bg-light">
    <div class="row g-0">
        {{-- Coluna Esquerda --}}
        <div class="col-md-7 p-4 border-end">
            <h6 class="text-uppercase fw-bold text-muted mb-4 small"><i class="bi bi-info-circle me-1"></i> {{ __('Especificações') }}</h6>
            
            <div class="row g-4 mb-4">
                <div class="col-12">
                    <small class="text-muted d-block mb-1">{{ __('Produtor / Origem') }}</small>
                    <span class="h5 fw-bold text-dark">{{ $lote->origin }}</span>
                </div>

                <div class="col-12">
                    <small class="text-muted d-block mb-2">{{ __('Localização no Armazém') }}</small>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($lote->locations as $loc)
                            <div class="bg-dark text-white px-3 py-2 rounded shadow-sm border border-secondary">
                                <i class="bi bi-geo-alt me-1 text-warning"></i>
                                <strong>{{ $loc->address_row }}{{ $loc->address_pos }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-12">
                    <div class="p-3 rounded-4 bg-white shadow-sm border">
                        <small class="text-muted d-block mb-2">{{ __('Volume Atual Consolidado') }}</small>
                        <div class="d-flex align-items-end gap-2">
                            <h2 class="fw-bold mb-0 text-success">{{ $lote->quantity_bags }} <small class="fs-6 text-muted">{{ __('Sacas') }}</small></h2>
                            <span class="h3 fw-bold mb-0 text-muted ms-auto">{{ \App\Support\LocalizedNumber::format($lote->total_weight, 1) }}kg</span>
                        </div>
                    </div>
                </div>
            </div>

            <h6 class="text-uppercase fw-bold text-muted mb-3 small"><i class="bi bi-box-arrow-up me-1"></i> {{ __('Histórico de Saídas (7 dias)') }}</h6>
            <div class="bg-white rounded-3 border shadow-sm overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0 align-middle" style="font-size: 0.72rem;">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th class="ps-3 py-2">{{ __('DATA - HORA') }}</th>
                                <th>{{ __('QTD') }}</th>
                                <th>{{ __('END.') }}</th>
                                <th>{{ __('JUSTIFICATIVA') }}</th>
                                <th class="text-center">{{ __('OBS') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lote->movements as $saida)
                                <tr>
                                    {{-- FORMATO: DATA - HORA:MIN:SEG --}}
                                    <td class="ps-3 fw-bold text-nowrap">{{ \App\Support\OperationalTime::local($saida->created_at)->format(__('d/m') . ' - H:i:s') }}</td>
                                    <td class="fw-bold text-danger text-nowrap">-{{ \App\Support\LocalizedNumber::format($saida->weight, 1) }}kg</td>
                                    <td><span class="badge bg-secondary">{{ $saida->location->address_row ?? '' }}{{ $saida->location->address_pos ?? '' }}</span></td>
                                    <td class="text-truncate" style="max-width: 100px;">{{ $saida->reason }}</td>
                                    <td class="text-center">
                                        @if($saida->notes)
                                            <i class="bi bi-chat-left-text-fill text-primary"
                                               style="cursor: help; font-size: 1.1rem;"
                                               data-bs-toggle="tooltip"
                                               title="{{ __('Observação:') }} {{ $saida->notes }}"></i>
                                        @else
                                            <span class="text-muted opacity-50">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted italic">{{ __('Nenhuma saída recente.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Coluna Direita --}}
        <div class="col-md-5 p-4 bg-white">
            <h6 class="text-uppercase fw-bold text-muted mb-3 small"><i class="bi bi-cup-hot me-1"></i> {{ __('Perfil Sensorial') }}</h6>
            @if($lote->sensoryProfile)
                <div class="p-3 rounded-3 d-flex align-items-center gap-3 mb-5" style="background-color: {{ $lote->sensoryProfile->color_hex }}15; border: 1px solid {{ $lote->sensoryProfile->color_hex }}30;">
                    <div style="width: 10px; height: 35px; border-radius: 5px; background-color: {{ $lote->sensoryProfile->color_hex }};"></div>
                    <span class="fw-bold text-dark">{{ $lote->sensoryProfile->name }}</span>
                </div>
            @endif

            <h6 class="text-uppercase fw-bold text-muted mb-3 small"><i class="bi bi-paperclip me-1"></i> {{ __('Arquivos & Laudos') }}</h6>
            @include('green-coffee.partials.attachment_list', ['canManage' => false])
        </div>
    </div>
</div>

<div class="modal-footer border-0 p-4 bg-light">
    <button type="button" class="btn btn-dark w-100 py-3 rounded-pill fw-bold" data-bs-dismiss="modal">{{ __('FECHAR FICHA') }}</button>
</div>
