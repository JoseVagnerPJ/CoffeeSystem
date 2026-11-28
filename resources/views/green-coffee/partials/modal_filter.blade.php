<div class="modal fade no-print" id="stockAdvancedFilters" tabindex="-1" aria-labelledby="stockAdvancedTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="GET" action="{{ route('estoque.index') }}">
            <input type="hidden" name="search" value="{{ $stockFilters['search'] ?? '' }}">
            <div class="modal-header">
                <h2 class="modal-title h5" id="stockAdvancedTitle">{{ __('Filtros Avançados') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    @foreach(['reference' => __('Referência'), 'supplier' => __('Fornecedor'), 'process' => __('Processo')] as $key => $label)
                        <div class="col-sm-4">
                            <label for="stock-filter-{{ $key }}" class="form-label">{{ $label }}</label>
                            <input id="stock-filter-{{ $key }}" class="form-control" name="{{ $key }}"
                                   maxlength="255" value="{{ $stockFilters[$key] ?? '' }}">
                        </div>
                    @endforeach
                    <div class="col-sm-6">
                        <label for="stock-filter-profile" class="form-label">{{ __('Perfil Sensorial') }}</label>
                        <select id="stock-filter-profile" name="profile" class="form-select">
                            <option value="">{{ __('Todos') }}</option>
                            @foreach($perfis as $perfil)
                                <option value="{{ $perfil->id }}" @selected(($stockFilters['profile'] ?? null) == $perfil->id)>{{ $perfil->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6">
                        <label for="stock-filter-origin" class="form-label">{{ __('Tipo de fornecedor') }}</label>
                        <select id="stock-filter-origin" name="origin_type" class="form-select">
                            <option value="">{{ __('Todos') }}</option>
                            @foreach($stockOriginTypes as $type => $label)
                                <option value="{{ $type }}" @selected(($stockFilters['origin_type'] ?? null) === $type)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label for="stock-filter-location" class="form-label">{{ __('Endereçamento') }}</label>
                        <select id="stock-filter-location" name="location_status" class="form-select">
                            <option value="">{{ __('Todos') }}</option>
                            <option value="addressed" @selected(($stockFilters['location_status'] ?? null) === 'addressed')>{{ __('Com endereço') }}</option>
                            <option value="unaddressed" @selected(($stockFilters['location_status'] ?? null) === 'unaddressed')>{{ __('Sem endereço') }}</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label for="stock-filter-row" class="form-label">{{ __('Fileira') }}</label>
                        <input id="stock-filter-row" class="form-control" name="location_row" maxlength="20" value="{{ $stockFilters['location_row'] ?? '' }}">
                    </div>
                    <div class="col-sm-4">
                        <label for="stock-filter-position" class="form-label">{{ __('Posição') }}</label>
                        <input id="stock-filter-position" class="form-control" name="location_position" type="number" min="1" value="{{ $stockFilters['location_position'] ?? '' }}">
                    </div>
                    @foreach(['date_start' => __('Recebido a partir de'), 'date_end' => __('Recebido até')] as $key => $label)
                        <div class="col-sm-6">
                            <label for="stock-filter-{{ $key }}" class="form-label">{{ $label }}</label>
                            <input id="stock-filter-{{ $key }}" class="form-control" name="{{ $key }}" type="date" value="{{ $stockFilters[$key] ?? '' }}">
                        </div>
                    @endforeach
                    @foreach(['min_weight' => __('Peso mínimo (kg)'), 'max_weight' => __('Peso máximo (kg)'), 'min_bags' => __('Mínimo de sacas'), 'max_bags' => __('Máximo de sacas')] as $key => $label)
                        <div class="col-6 col-lg-3">
                            <label for="stock-filter-{{ $key }}" class="form-label">{{ $label }}</label>
                            <input id="stock-filter-{{ $key }}" class="form-control" name="{{ $key }}" type="number" min="0"
                                   step="{{ str_ends_with($key, 'weight') ? '0.01' : '1' }}" value="{{ $stockFilters[$key] ?? '' }}">
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <a class="btn btn-outline-secondary" href="{{ route('estoque.index', \Illuminate\Support\Arr::only($stockFilters, ['search'])) }}">{{ __('Limpar') }}</a>
                <button type="submit" class="btn btn-dark">{{ __('Aplicar Filtros') }}</button>
            </div>
        </form>
    </div>
</div>
