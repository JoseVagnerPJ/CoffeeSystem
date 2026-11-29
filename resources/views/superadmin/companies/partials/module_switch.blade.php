@php
    $id = $prefix . '-module-' . $key;
@endphp
<div class="form-check form-switch mb-0">
    <input type="hidden" name="module_{{ $key }}" value="0">
    <input class="form-check-input" type="checkbox" role="switch" id="{{ $id }}"
           name="module_{{ $key }}" value="1" data-module="{{ $key }}"
           @if($checked) checked @endif @if($readOnly) disabled @endif>
    <label class="form-check-label fw-semibold" for="{{ $id }}">
        <i class="bi {{ $option['icon'] }} me-1" aria-hidden="true"></i>{{ __($option['label']) }}
    </label>
</div>
