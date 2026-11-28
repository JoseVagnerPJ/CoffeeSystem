<section class="print-filters mb-3" data-list-report-filters="{{ $tableId }}"
         data-search-label="{{ __('Busca') }}"
         data-column-label="{{ __('Coluna :column') }}"
         data-no-selection="{{ __('Nenhum valor selecionado') }}"
         @if(!$reportFilters) hidden @endif>
    <h3 class="h6 fw-bold mb-1">{{ __('Filtros aplicados') }}</h3>
    <dl class="print-filter-values mb-0">
        @foreach($reportFilters as $label => $value)
            <div>
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
</section>
