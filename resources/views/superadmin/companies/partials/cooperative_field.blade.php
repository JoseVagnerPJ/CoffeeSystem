<div class="mb-3">
    <label class="form-label small fw-bold" for="{{ $id }}">{{ __('É uma cooperativa?') }}</label>
    <select class="form-select" name="is_cooperative" id="{{ $id }}" @if($readOnly) disabled @endif>
        <option value="0">{{ __('Não') }}</option>
        <option value="1">{{ __('Sim') }}</option>
    </select>
</div>
