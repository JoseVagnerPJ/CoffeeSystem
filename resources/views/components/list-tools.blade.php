<div id="listColumnMenu" class="list-column-menu no-print shadow" role="dialog" aria-labelledby="listColumnTitle" hidden
     data-column-label="{{ __('Filtrar e ordenar :column') }}"
     data-empty-value="{{ __('(Em branco)') }}"
     data-no-matches="{{ __('Nenhum resultado para os filtros selecionados.') }}">
    <h2 class="h6 mb-2" id="listColumnTitle"></h2>
    <div class="d-grid gap-1 mb-3">
        <button type="button" class="btn btn-sm btn-outline-secondary text-start" data-list-sort="ascending">
            <i class="bi bi-sort-up me-1" aria-hidden="true"></i>{{ __('Ordenar crescente') }}
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary text-start" data-list-sort="descending">
            <i class="bi bi-sort-down me-1" aria-hidden="true"></i>{{ __('Ordenar decrescente') }}
        </button>
    </div>
    <input type="search" class="form-control form-control-sm mb-2" id="listColumnSearch"
           placeholder="{{ __('Buscar valores...') }}" aria-label="{{ __('Buscar valores...') }}">
    <label class="list-column-option mb-1">
        <input type="checkbox" class="form-check-input" id="listColumnSelectAll">
        <span>{{ __('Selecionar todos') }}</span>
    </label>
    <div class="list-column-options border rounded mb-2" id="listColumnOptions"></div>
    <div class="d-flex justify-content-between gap-2">
        <button class="btn btn-sm btn-outline-secondary" type="button" id="listColumnClear">{{ __('Limpar') }}</button>
        <button class="btn btn-sm btn-dark" type="button" id="listColumnApply">{{ __('Aplicar') }}</button>
    </div>
</div>

<div class="modal fade no-print" id="listAdvancedFilters" tabindex="-1" aria-labelledby="listAdvancedTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="listAdvancedTitle">{{ __('Filtros Avançados') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
            </div>
            <div class="modal-body" id="listAdvancedFields"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" id="listAdvancedClear">{{ __('Limpar') }}</button>
                <button type="submit" class="btn btn-dark">{{ __('Aplicar Filtros') }}</button>
            </div>
        </form>
    </div>
</div>
