<div class="modal" id="modalInfoProducer{{ $p->id }}" tabindex="-1" aria-hidden="true" aria-labelledby="supplierProducerTitle{{ $p->id }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 bg-light">
                <h5 class="fw-bold mb-0 text-info" id="supplierProducerTitle{{ $p->id }}"><i class="bi bi-person-badge me-2" aria-hidden="true"></i>{{ __('Ficha do Produtor') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-4">
                    <span class="info-label">{{ __('Nome Completo') }}</span>
                    <h5 class="fw-bold text-dark">{{ $p->name }}</h5>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <span class="info-label">CPF</span>
                        <p class="fw-bold mb-0">{{ $p->cpf ?? '---' }}</p>
                    </div>
                    <div class="col-6">
                        <span class="info-label">{{ __('Contato') }}</span>
                        <p class="fw-bold mb-0">{{ $p->contact ?? '---' }}</p>
                    </div>
                </div>
                
                <h6 class="fw-bold small border-bottom pb-2 mb-3 text-uppercase text-secondary">{{ __('Fazendas Vinculadas') }}</h6>
                <div class="list-group list-group-flush mb-4">
                    @forelse($p->farms as $farm)
                        <div class="list-group-item px-0 py-2 d-flex align-items-center gap-2 border-0">
                            <i class="bi bi-patch-check-fill text-success me-2"></i>
                            <div>
                                <span class="small fw-bold">{{ $farm->name }}</span>
                                @if($farm->city)
                                    <small class="d-block text-muted">{{ $farm->city }}{{ $farm->state ? '/' . $farm->state : '' }}</small>
                                @endif
                                @if($farm->companies->isNotEmpty())
                                    <small class="d-block text-muted">{{ __('Via fazenda: :names', ['names' => $farm->companies->pluck('name')->implode(', ')]) }}</small>
                                @endif
                            </div>
                            @include('registries.suppliers.partials.unlink_button', [
                                'pair' => ['producer', $p->id, 'farm', $farm->id], 'relatedName' => $farm->name,
                            ])
                        </div>
                    @empty
                        <p class="small text-muted italic">{{ __('Nenhuma fazenda vinculada.') }}</p>
                    @endforelse
                </div>

                <h6 class="fw-bold small border-bottom pb-2 mb-3 text-uppercase text-secondary">{{ __('Empresas vinculadas diretamente') }}</h6>
                <div class="list-group list-group-flush mb-4">
                    @forelse($p->companies as $company)
                        <div class="list-group-item px-0 py-2 d-flex align-items-center border-0">
                            <i class="bi bi-buildings text-primary me-2"></i>
                            <div>
                                <span class="small fw-bold">{{ $company->name }}</span>
                                @if($company->action_type)
                                    <small class="d-block text-muted">{{ __($company->action_type) }}</small>
                                @endif
                            </div>
                            @include('registries.suppliers.partials.unlink_button', [
                                'pair' => ['producer', $p->id, 'company', $company->id], 'relatedName' => $company->name,
                            ])
                        </div>
                    @empty
                        <p class="small text-muted italic">{{ __('Nenhuma empresa vinculada diretamente.') }}</p>
                    @endforelse
                </div>

                <h6 class="fw-bold small border-bottom pb-2 mb-3 text-uppercase text-success" style="font-size: 0.7rem;">{{ __('Amostras Registradas') }}</h6>
                <div class="list-group list-group-flush">
                    @forelse($p->samples as $sample)
                        <div class="list-group-item px-0 py-2 d-flex align-items-center border-0 border-bottom">
                            <i class="bi bi-box-seam text-success me-2"></i>
                            <div>
                                <span class="d-block small fw-bold text-dark">{{ $sample->name }}</span>
                                <small class="text-muted" style="font-size: 0.65rem;">{{ __('Lote:') }} {{ $sample->supplier_batch }} | {{ __('Variedade:') }} {{ $sample->variety }}</small>
                            </div>
                            <span class="ms-auto badge bg-success bg-opacity-10 text-success border-0 small">#{{ $sample->id }}</span>
                        </div>
                    @empty
                        <p class="small text-muted italic">{{ __('Nenhuma amostra vinculada a este produtor.') }}</p>
                    @endforelse
                </div>
            </div>
            @include('registries.suppliers.partials.details_footer', ['supplier' => $p, 'type' => 'producer'])
        </div>
    </div>
</div>
