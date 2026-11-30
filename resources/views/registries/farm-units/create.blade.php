@php
    $editing = $editingFarm ?? null;
    $modalId = $editing ? 'editFarmUnit' . $editing->id : 'createFarmUnit';
    $bag = $editing ? 'farm-' . $editing->id : 'farm';
    $hasErrors = $errors->getBag($bag)->any();
    $value = fn ($key, $default = '') => $hasErrors ? old($key, $default) : ($editing ? $editing->$key : $default);
    $processing = $value('has_processing', null);
    $sections = [
        __('Propriedade') => [
            ['name', __('Nome da Fazenda'), 'text', 'col-12', ['maxlength' => 150, 'required' => true]],
            ['total_area_ha', __('Área total (ha)'), 'number', 'col-sm-6', ['min' => 0, 'max' => '99999999.99', 'step' => '0.01']],
        ],
        __('Localização') => [
            ['city', __('Município'), 'text', 'col-md-5', ['maxlength' => 100]],
            ['state', __('Estado / província'), 'text', 'col-md-3', ['maxlength' => 80]],
            ['country', __('País'), 'text', 'col-md-4', ['maxlength' => 80]],
            ['region', __('Região / comunidade'), 'text', 'col-sm-8', ['maxlength' => 100]],
            ['altitude', __('Altitude (m)'), 'number', 'col-sm-4', ['min' => 0, 'max' => 9000]],
            ['latitude', __('Latitude'), 'number', 'col-sm-6', ['min' => -90, 'max' => 90, 'step' => '0.000001']],
            ['longitude', __('Longitude'), 'number', 'col-sm-6', ['min' => -180, 'max' => 180, 'step' => '0.000001']],
        ],
        __('Operação') => [
            ['varieties', __('Variedades de café'), 'text', 'col-12', ['maxlength' => 255]],
            ['responsible', __('Responsável'), 'text', 'col-sm-6', ['maxlength' => 150]],
            ['contact', __('Contato'), 'text', 'col-sm-6', ['maxlength' => 150]],
        ],
    ];
@endphp

<div class="modal" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ $editing ? route('registries.farm-units.update', $editing->id) : route('registries.farm-units.store') }}">
            @csrf
            @if($editing) @method('PATCH') @endif
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $modalId }}Title">{{ $editing ? __('Editar fazenda') : __('Nova Fazenda') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">{{ __('Apenas o nome é obrigatório. Os demais dados podem ser informados conforme disponíveis.') }}</p>
                @foreach($sections as $label => $fields)
                    <fieldset class="mb-3">
                        <legend class="h6 fw-semibold">{{ $label }}</legend>
                        <div class="row g-2">
                            @foreach($fields as [$key, $fieldLabel, $inputType, $class, $attributes])
                                <div class="{{ $class }}">
                                    <label class="form-label small" for="{{ $modalId }}-{{ $key }}">{{ $fieldLabel }}</label>
                                    <input id="{{ $modalId }}-{{ $key }}" name="{{ $key }}" type="{{ $inputType }}"
                                           class="form-control @error($key, $bag) is-invalid @enderror"
                                           value="{{ $value($key, $key === 'country' ? __('Brasil') : '') }}"
                                           @foreach($attributes as $attribute => $attributeValue) {{ $attribute }}="{{ $attributeValue }}" @endforeach>
                                    @error($key, $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <div class="mb-3">
                    <label class="form-label small" for="{{ $modalId }}-processing">{{ __('Benefício no local') }}</label>
                    <select class="form-select @error('has_processing', $bag) is-invalid @enderror" id="{{ $modalId }}-processing" name="has_processing">
                        <option value="">{{ __('Não informado') }}</option>
                        <option value="1" @if($processing !== null && (bool) $processing) selected @endif>{{ __('Sim') }}</option>
                        <option value="0" @if($processing !== null && !(bool) $processing) selected @endif>{{ __('Não') }}</option>
                    </select>
                    @error('has_processing', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="form-label small" for="{{ $modalId }}-notes">{{ __('Observações') }}</label>
                    <textarea id="{{ $modalId }}-notes" name="notes" class="form-control @error('notes', $bag) is-invalid @enderror" rows="3" maxlength="2000">{{ $value('notes') }}</textarea>
                    @error('notes', $bag) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                <button type="submit" class="btn btn-dark">{{ __('Salvar fazenda') }}</button>
            </div>
        </form>
    </div>
</div>

@if($hasErrors)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById(@json($modalId))).show();
            });
        </script>
    @endpush
@endif
