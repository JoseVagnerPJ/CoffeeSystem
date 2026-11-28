<div class="col-sm-6 col-xl-3">
    <label for="report-{{ $key }}" class="form-label small fw-semibold">{{ $field['label'] }}</label>
    @if($field['type'] === 'select')
        <select name="{{ $key }}" id="report-{{ $key }}" class="form-select form-select-sm">
            <option value="">{{ __('Todos') }}</option>
            @foreach($field['options'] as $value => $name)
                <option value="{{ $value }}" @selected((string) ($filters[$key] ?? '') === (string) $value)>{{ $name }}</option>
            @endforeach
        </select>
    @else
        <input name="{{ $key }}" id="report-{{ $key }}" type="{{ $field['type'] }}" class="form-control form-control-sm"
               value="{{ $filters[$key] ?? '' }}"
               @if($field['type'] === 'number') min="0" step="{{ $field['step'] }}" @endif
               @if($field['type'] === 'text') maxlength="150" @endif>
    @endif
</div>
