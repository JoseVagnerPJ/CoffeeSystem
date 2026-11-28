<div class="list-toolbar no-print {{ $toolbarClass ?? '' }}">
    @isset($searchAction)
        <form method="GET" action="{{ $searchAction }}" class="list-search input-group input-group-sm" role="search">
            @foreach($searchParameters ?? [] as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <input type="search" name="{{ $searchName ?? 'search' }}" class="form-control" value="{{ request($searchName ?? 'search') }}"
                   placeholder="{{ $placeholder ?? __('Buscar na tabela...') }}" aria-label="{{ $placeholder ?? __('Buscar na tabela...') }}">
            <button type="submit" class="btn btn-outline-secondary">
                <i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">{{ __('Buscar') }}</span>
            </button>
        </form>
    @else
        <div class="list-search input-group input-group-sm" role="search">
            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input type="search" class="form-control" data-list-search="{{ $tableId }}" value="{{ $searchValue ?? '' }}"
                   placeholder="{{ $placeholder ?? __('Buscar na tabela...') }}" aria-label="{{ $placeholder ?? __('Buscar na tabela...') }}">
        </div>
    @endisset
    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" data-bs-toggle="modal"
            data-bs-target="#{{ $filterModal ?? 'listAdvancedFilters' }}"
            @if(!isset($filterModal)) data-list-advanced="{{ $tableId }}" @endif>
        <i class="bi bi-sliders me-1" aria-hidden="true"></i>{{ __('Filtros Avançados') }}
        @if(!empty($filterCount))
            <span class="badge text-bg-secondary ms-1">{{ $filterCount }}</span>
        @endif
    </button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-list-reset="{{ $tableId }}" hidden>{{ __('Limpar filtros da tabela') }}</button>
</div>
