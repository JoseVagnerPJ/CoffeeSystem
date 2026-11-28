<div class="modal fade" id="modalFilterSupplier" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: var(--q-coffee-ink, var(--coffee-brown));">
                    <i class="bi bi-sliders me-2"></i>{{ __('Filtros Avançados') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="{{ route('registries.suppliers.index') }}" method="GET" id="filterForm">
                <input type="hidden" name="tab" id="modal_active_tab" value="{{ $activeTab ?? 'producers' }}">
                <input type="hidden" name="search" value="{{ request('search') }}">

                <div class="modal-body p-4">
                    <div class="row g-3">
                        {{-- Seleção de Categoria Principal --}}
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">{{ __('Exibir apenas na categoria:') }}</label>
                            <select name="filter_type" id="select_filter_type_modal" class="form-select shadow-sm">
                                <option value="">{{ __('Todas as categorias') }}</option>
                                <option value="producer" {{ request('filter_type') == 'producer' ? 'selected' : '' }}>{{ __('Produtores') }}</option>
                                <option value="farm" {{ request('filter_type') == 'farm' ? 'selected' : '' }}>{{ __('Fazendas') }}</option>
                                <option value="company" {{ request('filter_type') == 'company' ? 'selected' : '' }}>{{ __('Empresas / Cooperativas') }}</option>
                            </select>
                        </div>

                        {{-- Internacional --}}
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">{{ __('Origem:') }}</label>
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" name="filter_intl" id="filter_intl_modal" value="1" {{ request('filter_intl') ? 'checked' : '' }}>
                                <label class="form-check-label small text-muted" for="filter_intl_modal">{{ __('Fornecedor Internacional') }}</label>
                            </div>
                        </div>

                        {{-- Estado (UF) - Escondido dinamicamente se for internacional --}}
                        <div class="col-md-6" id="container_filter_state">
                            <label class="form-label small fw-bold text-muted">{{ __('Estado (UF):') }}</label>
                            <input type="text" name="filter_state" id="input_filter_state" class="form-control shadow-sm" placeholder="{{ __('Ex: MG') }}" value="{{ request('filter_state') }}" maxlength="2" style="text-transform: uppercase;">
                        </div>

                        {{-- CAMPOS ESPECÍFICOS: FAZENDA --}}
                        <div id="group_farm_filters_modal" class="col-12 d-none">
                            <div class="row g-3 border-top pt-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">{{ __('Altitude Mínima:') }}</label>
                                    <div class="input-group shadow-sm">
                                        <input type="number" name="filter_altitude" class="form-control" value="{{ request('filter_altitude') }}">
                                        <span class="input-group-text small">m</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">{{ __('Variedade:') }}</label>
                                    <input type="text" name="filter_variety" class="form-control shadow-sm" placeholder="{{ __('Ex: Geisha') }}" value="{{ request('filter_variety') }}">
                                </div>
                            </div>
                        </div>

                        {{-- CAMPOS ESPECÍFICOS: EMPRESA --}}
                        <div id="group_company_filters_modal" class="col-12 d-none">
                            <div class="border-top pt-3">
                                <label class="form-label small fw-bold text-muted">{{ __('Tipo de Atuação:') }}</label>
                                <select name="filter_action" class="form-select shadow-sm">
                                    <option value="">{{ __('Todos os tipos') }}</option>
                                    <option value="Cooperativa" {{ request('filter_action') == 'Cooperativa' ? 'selected' : '' }}>{{ __('Cooperativa') }}</option>
                                    <option value="Exportadora" {{ request('filter_action') == 'Exportadora' ? 'selected' : '' }}>{{ __('Exportadora') }}</option>
                                    <option value="Distribuidora" {{ request('filter_action') == 'Distribuidora' ? 'selected' : '' }}>{{ __('Distribuidora') }}</option>
                                    <option value="Fazenda Independente" {{ request('filter_action') == 'Fazenda Independente' ? 'selected' : '' }}>{{ __('Fazenda Independente') }}</option>
                                    <option value="Outros" {{ request('filter_action') == 'Outros' ? 'selected' : '' }}>{{ __('Outros') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 p-4 pt-0 text-end">
                    <a id="clearSupplierFilters" href="{{ route('registries.suppliers.index', ['tab' => $activeTab ?? 'producers', 'search' => request('search')]) }}" class="btn btn-light px-4 rounded-pill text-muted">{{ __('Limpar') }}</a>
                    <button type="submit" class="btn btn-dark px-4 rounded-pill fw-bold">{{ __('Aplicar Filtros') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function updateModalFilters() {
        const type = document.getElementById('select_filter_type_modal').value;
        const farmGroup = document.getElementById('group_farm_filters_modal');
        const companyGroup = document.getElementById('group_company_filters_modal');
        const tabInput = document.getElementById('modal_active_tab');
        
        // Lógica Internacional vs Estado
        const isIntl = document.getElementById('filter_intl_modal').checked;
        const stateContainer = document.getElementById('container_filter_state');
        const stateInput = document.getElementById('input_filter_state');

        if(farmGroup) farmGroup.classList.toggle('d-none', type !== 'farm');
        if(companyGroup) companyGroup.classList.toggle('d-none', type !== 'company');

        if (isIntl) {
            stateContainer.classList.add('d-none');
            stateInput.value = ''; // Limpa o estado se marcar internacional
        } else {
            stateContainer.classList.remove('d-none');
        }

        const mapping = {
            'producer': 'producers',
            'farm': 'farms',
            'company': 'companies'
        };

        if (mapping[type]) tabInput.value = mapping[type];
        const clearLink = document.getElementById('clearSupplierFilters');
        const clearUrl = new URL(clearLink.href);
        clearUrl.searchParams.set('tab', tabInput.value);
        clearLink.href = clearUrl;
    }

    // Eventos
    const filterTypeSelect = document.getElementById('select_filter_type_modal');
    const filterIntlCheck = document.getElementById('filter_intl_modal');

    if(filterTypeSelect) filterTypeSelect.addEventListener('change', updateModalFilters);
    if(filterIntlCheck) filterIntlCheck.addEventListener('change', updateModalFilters);

    document.addEventListener('DOMContentLoaded', updateModalFilters);
</script>
