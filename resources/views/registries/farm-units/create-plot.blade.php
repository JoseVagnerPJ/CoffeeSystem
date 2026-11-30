@php
    $editing = $editingPlot ?? null;
    $modalId = $editing ? 'editFarmPlot' . $editing->id : 'createFarmPlot';
    $bag = $editing ? 'plot-' . $editing->id : 'plot';
    $hasErrors = $errors->getBag($bag)->any();
    $value = fn ($key) => $hasErrors ? old($key) : $editing?->$key;
    $hasUnproductiveArea = (bool) $value('has_unproductive_area');
@endphp
<div class="modal" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ $editing ? route('registries.farm-units.plots.update', $editing->id) : route('registries.farm-units.plots.store') }}">
            @csrf
            @if($editing) @method('PATCH') @endif
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $modalId }}Title">{{ $editing ? __('Editar talhão') : __('Novo Talhão') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="{{ $modalId }}-farm" class="form-label">{{ __('Fazenda') }}</label>
                        <select id="{{ $modalId }}-farm" name="farm_unit_id" class="form-select @error('farm_unit_id', $bag) is-invalid @enderror" required>
                            <option value="">{{ __('Selecione uma fazenda') }}</option>
                            @foreach($farms as $farm)
                                <option value="{{ $farm->id }}" @if((string) $value('farm_unit_id') === (string) $farm->id) selected @endif>{{ $farm->name }}@if($farm->city || $farm->state) ({{ implode('/', array_filter([$farm->city, $farm->state])) }})@endif</option>
                            @endforeach
                        </select>
                        @error('farm_unit_id', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label for="{{ $modalId }}-name" class="form-label">{{ __('Nome do talhão') }}</label>
                        <input id="{{ $modalId }}-name" name="name" class="form-control @error('name', $bag) is-invalid @enderror" value="{{ $value('name') }}" maxlength="150" required>
                        @error('name', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label for="{{ $modalId }}-productive-area" class="form-label">{{ __('Área produtiva (ha)') }}</label>
                        <input id="{{ $modalId }}-productive-area" name="productive_area_ha" type="number" min="0" max="99999999.99" step="0.01"
                               class="form-control @error('productive_area_ha', $bag) is-invalid @enderror" value="{{ $value('productive_area_ha') }}" required>
                        @error('productive_area_ha', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="has_unproductive_area" value="0">
                        <div class="form-check form-switch">
                            <input id="{{ $modalId }}-has-unproductive-area" name="has_unproductive_area" class="form-check-input @error('has_unproductive_area', $bag) is-invalid @enderror"
                                   type="checkbox" role="switch" value="1" aria-controls="{{ $modalId }}-unproductive-field" @if($hasUnproductiveArea) checked @endif>
                            <label for="{{ $modalId }}-has-unproductive-area" class="form-check-label">{{ __('Possui área improdutiva?') }}</label>
                            @error('has_unproductive_area', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="col-12" id="{{ $modalId }}-unproductive-field" @unless($hasUnproductiveArea) hidden @endunless>
                        <label for="{{ $modalId }}-unproductive-area" class="form-label">{{ __('Área improdutiva (ha)') }}</label>
                        <input id="{{ $modalId }}-unproductive-area" name="unproductive_area_ha" type="number" min="0" max="99999999.99" step="0.01"
                               class="form-control @error('unproductive_area_ha', $bag) is-invalid @enderror"
                               value="{{ $value('unproductive_area_ha') }}" @unless($hasUnproductiveArea) disabled @endunless>
                        @error('unproductive_area_ha', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-sm-7">
                        <label for="{{ $modalId }}-variety" class="form-label">{{ __('Variedade') }}</label>
                        <input id="{{ $modalId }}-variety" name="variety" class="form-control @error('variety', $bag) is-invalid @enderror" value="{{ $value('variety') }}" maxlength="150">
                        @error('variety', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-sm-5">
                        <label for="{{ $modalId }}-planting-year" class="form-label">{{ __('Ano de plantio') }}</label>
                        <input id="{{ $modalId }}-planting-year" name="planting_year" type="number" min="1900" max="{{ \App\Support\OperationalTime::now()->year }}"
                               class="form-control @error('planting_year', $bag) is-invalid @enderror" value="{{ $value('planting_year') }}">
                        @error('planting_year', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                <button type="submit" class="btn btn-dark">{{ __('Salvar talhão') }}</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const modal = document.getElementById(@json($modalId));
            const toggle = modal.querySelector('[name="has_unproductive_area"][type="checkbox"]');
            const area = modal.querySelector('[name="unproductive_area_ha"]');
            toggle.addEventListener('change', () => {
                area.parentElement.hidden = !toggle.checked;
                area.disabled = !toggle.checked;
            });
            @if($hasErrors)
                document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(modal).show());
            @endif
        })();
    </script>
@endpush
