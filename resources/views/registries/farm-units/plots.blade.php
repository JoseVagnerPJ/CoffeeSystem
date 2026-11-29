@php
    $farmsById = $farms->keyBy('id');
@endphp
<section class="card p-3 shadow-sm">
    @include('components.list-toolbar', ['tableId' => 'farmPlotsTable', 'placeholder' => __('Buscar talhão ou fazenda...')])
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="farmPlotsTable" data-list-table>
            <thead class="table-light">
                <tr>
                    <th scope="col">{{ __('Talhão') }}</th>
                    <th scope="col">{{ __('Fazenda') }}</th>
                    <th scope="col">{{ __('Área produtiva (ha)') }}</th>
                    <th scope="col">{{ __('Possui área improdutiva?') }}</th>
                    <th scope="col">{{ __('Área improdutiva (ha)') }}</th>
                    <th scope="col">{{ __('Variedade') }}</th>
                    <th scope="col">{{ __('Ano de plantio') }}</th>
                    @unless($inModule ?? false)
                        <th scope="col" class="text-end" data-list-skip>{{ __('Ações') }}</th>
                    @endunless
                </tr>
            </thead>
            <tbody>
                @forelse($plots as $plot)
                    <tr id="talhao-{{ $plot->id }}">
                        <td class="fw-semibold">{{ $plot->name }}</td>
                        <td>{{ $farmsById->get($plot->farm_unit_id)->name }}</td>
                        <td data-sort-value="{{ $plot->productive_area_ha }}">{{ \App\Support\LocalizedNumber::format($plot->productive_area_ha, 2) }}</td>
                        <td>{{ $plot->has_unproductive_area ? __('Sim') : __('Não') }}</td>
                        <td data-sort-value="{{ $plot->unproductive_area_ha }}">
                            {{ $plot->unproductive_area_ha === null ? '—' : \App\Support\LocalizedNumber::format($plot->unproductive_area_ha, 2) }}
                        </td>
                        <td>{{ $plot->variety ?? '—' }}</td>
                        <td data-sort-value="{{ $plot->planting_year }}">{{ $plot->planting_year ?? '—' }}</td>
                        @unless($inModule ?? false)
                            <td>
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#viewFarmPlot{{ $plot->id }}"
                                            title="{{ __('Informações') }}" aria-label="{{ __('Informações') }}"><i class="bi bi-info-circle-fill text-info" aria-hidden="true"></i></button>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('modules.farms.show', $plot->farm_unit_id) }}#talhao-{{ $plot->id }}"
                                       title="{{ __('Abrir talhão no módulo Fazendas') }}" aria-label="{{ __('Abrir talhão no módulo Fazendas') }}">
                                        <i class="bi bi-hand-index-thumb" aria-hidden="true"></i>
                                    </a>
                                    @if($canCreate)
                                        @include('registries.farm-units.delete', [
                                            'deleteRoute' => route('registries.farm-units.plots.destroy', $plot->id),
                                            'warning' => __('Excluir o talhão :name? Esta ação é permanente.', ['name' => $plot->name]),
                                        ])
                                    @endif
                                </div>
                            </td>
                        @endunless
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ ($inModule ?? false) ? 7 : 8 }}" class="text-center text-muted py-4">
                            {{ $farms->isEmpty() ? __('Cadastre uma fazenda antes de adicionar talhões.') : __('Nenhum talhão cadastrado.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
