@if($alreadyLinked)
    <button class="btn btn-sm btn-outline-secondary btn-action" type="button" disabled
            title="{{ __('Já vinculado') }}" aria-label="{{ __('Já vinculado') }}">
        <i class="bi bi-check-lg" aria-hidden="true"></i>
    </button>
@else
    <form action="{{ route('registries.suppliers.link', [$type, $id]) }}" method="POST">
        @csrf
        <button class="btn btn-sm btn-success btn-action shadow-sm" type="submit" title="{{ $label }}" aria-label="{{ $label }}">
            <i class="bi bi-link-45deg" aria-hidden="true"></i>
        </button>
    </form>
@endif
