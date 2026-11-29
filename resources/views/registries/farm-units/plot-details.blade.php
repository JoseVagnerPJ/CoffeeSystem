@php
    $farmName = $farms->firstWhere('id', $plot->farm_unit_id)->name;
    $area = fn ($value) => $value === null ? '—' : \App\Support\LocalizedNumber::format($value, 2);
    $details = [
        __('Fazenda') => $farmName,
        __('Área produtiva (ha)') => $area($plot->productive_area_ha),
        __('Possui área improdutiva?') => $plot->has_unproductive_area ? __('Sim') : __('Não'),
        __('Área improdutiva (ha)') => $area($plot->unproductive_area_ha),
        __('Variedade') => $plot->variety,
        __('Ano de plantio') => $plot->planting_year,
    ];
@endphp
<div class="modal" id="viewFarmPlot{{ $plot->id }}" tabindex="-1" aria-labelledby="viewFarmPlotTitle{{ $plot->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="viewFarmPlotTitle{{ $plot->id }}">{{ $plot->name }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    @foreach($details as $label => $value)
                        <dt class="col-sm-6">{{ $label }}</dt>
                        <dd class="col-sm-6 text-break">{{ $value ?? '—' }}</dd>
                    @endforeach
                </dl>
            </div>
            @if($canCreate)
                <div class="modal-footer">
                    <button type="button" class="btn btn-dark" data-edit-modal="editFarmPlot{{ $plot->id }}">{{ __('Editar talhão') }}</button>
                </div>
            @endif
        </div>
    </div>
</div>
