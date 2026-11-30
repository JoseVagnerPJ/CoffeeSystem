@if(auth()->user()->hasPermission('supplier_full'))
    <form action="{{ route('registries.suppliers.unlink', $pair) }}" method="POST" class="ms-auto"
          onsubmit="return confirm({{ json_encode(__('Remover este vínculo com :name?', ['name' => $relatedName]), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Desvincular :name', ['name' => $relatedName]) }}"
                aria-label="{{ __('Desvincular :name', ['name' => $relatedName]) }}">
            <i class="bi bi-link-45deg me-1" aria-hidden="true"></i>{{ __('Desvincular') }}
        </button>
    </form>
@endif
