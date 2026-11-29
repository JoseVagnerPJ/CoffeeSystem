@php
    $details = [
        __('Área total (ha)') => $farm->total_area_ha === null ? null : \App\Support\LocalizedNumber::format($farm->total_area_ha, 2),
        __('Área de café (ha)') => \App\Support\LocalizedNumber::format($farm->productive_area_ha ?? 0, 2),
        __('Município') => $farm->city,
        __('Estado / província') => $farm->state,
        __('País') => $farm->country,
        __('Região / comunidade') => $farm->region,
        __('Altitude (m)') => $farm->altitude,
        __('Latitude') => $farm->latitude,
        __('Longitude') => $farm->longitude,
        __('Variedades de café') => $farm->varieties,
        __('Responsável') => $farm->responsible,
        __('Contato') => $farm->contact,
        __('Benefício no local') => $farm->has_processing === null ? null : ($farm->has_processing ? __('Sim') : __('Não')),
    ];
@endphp
<div class="modal" id="viewFarmUnit{{ $farm->id }}" tabindex="-1" aria-labelledby="viewFarmUnitTitle{{ $farm->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="viewFarmUnitTitle{{ $farm->id }}">{{ $farm->name }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0">
                    @foreach($details as $label => $value)
                        <dt class="col-sm-5">{{ $label }}</dt>
                        <dd class="col-sm-7 text-break">{{ $value ?? '—' }}</dd>
                    @endforeach
                    <dt class="col-sm-5">{{ __('Observações') }}</dt>
                    <dd class="col-sm-7 text-break">{{ $farm->notes ?? '—' }}</dd>
                </dl>
            </div>
            @if($canCreate)
                <div class="modal-footer">
                    <button type="button" class="btn btn-dark" data-edit-modal="editFarmUnit{{ $farm->id }}">{{ __('Editar fazenda') }}</button>
                </div>
            @endif
        </div>
    </div>
</div>
