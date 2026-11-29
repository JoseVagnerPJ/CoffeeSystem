<form method="POST" action="{{ $deleteRoute }}" onsubmit="return confirm({{ json_encode($warning, JSON_HEX_APOS | JSON_HEX_QUOT) }})">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Excluir') }}" aria-label="{{ __('Excluir') }}">
        <i class="bi bi-trash" aria-hidden="true"></i>
    </button>
</form>
