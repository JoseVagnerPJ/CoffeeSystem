@extends('layouts.app')

@section('title', __('Gestão de Fornecedores'))

@section('content')
<style>
    .btn-action { width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; padding: 0; transition: all 0.2s; }
    .btn-action:hover { transform: translateY(-2px); }
    .btn-group-custom { display: flex; gap: 5px; justify-content: flex-end; }
    .info-label { font-size: 0.65rem; font-weight: bold; text-transform: uppercase; color: var(--q-muted, #6c757d); display: block; margin-bottom: 2px; }
</style>

<div class="fade-in px-3">
    {{-- Cabeçalho Padronizado --}}
    <div class="row align-items-center mb-4 g-3">
        <div class="col-lg-6">
            <h2 class="h4 fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Gestão de Fornecedores') }}</h2>
            <p class="text-muted small mb-0">{{ __('Rastreabilidade e vínculos de origem.') }}</p>
        </div>

        <div class="col-lg-6 text-lg-end">
            <a href="{{ route('registries.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">{{ __('Voltar') }}</a>
        </div>
    </div>

    {{-- Alerta de Item Capturado --}}
    @if(session('captured_name'))
    <div class="alert bg-white border-start border-warning border-4 shadow-sm d-flex justify-content-between align-items-center mb-4 py-2" style="border-radius: 8px;">
        <div class="d-flex align-items-center">
            <div class="bg-warning-subtle p-2 rounded-circle me-3">
                <i class="bi bi-hand-index-thumb text-warning fs-5"></i>
            </div>
            <div>
                <span class="d-block small text-muted text-uppercase fw-bold" style="font-size: 0.65rem;">{{ __('Item na Mão') }}</span>
                <strong class="text-dark">{{ session('captured_name') }}</strong>
            </div>
        </div>
        <a href="{{ route('registries.suppliers.clear') }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-bold">{{ __('Soltar') }}</a>
    </div>
    @endif

    {{-- Alertas de Sucesso --}}
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm py-2 mb-4 small animate-fade-in">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
        </div>
    @endif

    {{-- Navegação por Abas --}}
    <ul class="nav nav-pills mb-4 shadow-sm p-2 bg-white rounded-pill" id="pills-tab" role="tablist" style="width: fit-content;">
        <li class="nav-item">
            <button class="nav-link {{ $activeTab == 'producers' ? 'active' : '' }} rounded-pill px-4" 
                    data-bs-toggle="pill" data-bs-target="#producers" type="button" onclick="updateTabParam('producers')">{{ __('Produtores') }}</button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab == 'farms' ? 'active' : '' }} rounded-pill px-4" 
                    data-bs-toggle="pill" data-bs-target="#farms" type="button" onclick="updateTabParam('farms')">{{ __('Fazendas') }}</button>
        </li>
        <li class="nav-item">
            <button class="nav-link {{ $activeTab == 'companies' ? 'active' : '' }} rounded-pill px-4" 
                    data-bs-toggle="pill" data-bs-target="#companies" type="button" onclick="updateTabParam('companies')">{{ __('Empresas') }}</button>
        </li>
    </ul>

    <div class="tab-content" id="pills-tabContent">
        
        {{-- ABA: PRODUTORES --}}
        <div class="tab-pane fade {{ $activeTab == 'producers' ? 'show active' : '' }}" id="producers" role="tabpanel">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 15px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">{{ __('Produtores Cadastrados') }}</h5>
                    @if(auth()->user()->hasPermission('supplier_full'))
                        <button class="btn btn-dark btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalProducer">{{ __('+ Novo Produtor') }}</button>
                    @else
                        <button class="btn btn-dark btn-sm rounded-pill px-3 opacity-50" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-lock-fill"></i> {{ __('+ Novo Produtor') }}</button>
                    @endif
                </div>
                @include('components.list-toolbar', [
                    'tableId' => 'supplierProducersTable',
                    'toolbarClass' => 'px-3',
                    'searchAction' => route('registries.suppliers.index'),
                    'searchParameters' => request()->only(['filter_state', 'filter_intl', 'filter_altitude', 'filter_variety', 'filter_action']) + ['tab' => 'producers'],
                    'placeholder' => __('Nome, documento ou cidade...'),
                    'filterModal' => 'modalFilterSupplier',
                ])
                <div class="table-responsive">
                    <table id="supplierProducersTable" data-list-table class="table table-hover align-middle">
                        <thead class="bg-light"><tr class="small text-muted text-uppercase"><th>{{ __('Nome') }}</th><th>CPF</th><th>{{ __('Contato') }}</th><th class="text-end pe-4" data-list-skip>{{ __('Ações') }}</th></tr></thead>
                        <tbody>
                            @forelse($producers as $p)
                            <tr>
                                <td class="fw-bold ps-3">{{ $p->name }}</td>
                                <td>{{ $p->cpf ?? '---' }}</td>
                                <td>{{ $p->contact ?? '---' }}</td>
                                <td class="text-end pe-4">
                                    <div class="btn-group-custom">
                                        <button class="btn btn-sm btn-white border btn-action text-info shadow-sm" data-bs-toggle="modal" data-bs-target="#modalInfoProducer{{ $p->id }}"><i class="bi bi-info-circle-fill"></i></button>
                                        
                                        @if(auth()->user()->hasPermission('supplier_full'))
                                            <a href="{{ route('registries.suppliers.capture', ['producer', $p->id]) }}" class="btn btn-sm btn-white border btn-action shadow-sm {{ session('captured_producer_id') == $p->id ? 'bg-warning border-warning' : '' }}"><i class="bi bi-hand-index-thumb"></i></a>
                                            <form action="{{ route('registries.suppliers.inactivate', ['producer', $p->id]) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="tab" value="producers">
                                                <button type="submit" class="btn btn-sm btn-white border btn-action text-danger shadow-sm" onclick="return confirm({{ json_encode(__('Excluir?'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-trash3"></i></button>
                                            </form>
                                        @else
                                            <button class="btn btn-sm btn-white border btn-action text-muted shadow-sm" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-lock-fill"></i></button>
                                            <button class="btn btn-sm btn-white border btn-action text-muted shadow-sm" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-lock-fill"></i></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @include('registries.suppliers.partials.modal_info_producer', ['p' => $p])
                            @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">{{ __('Nenhum produtor encontrado.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ABA: FAZENDAS --}}
        <div class="tab-pane fade {{ $activeTab == 'farms' ? 'show active' : '' }}" id="farms" role="tabpanel">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 15px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">{{ __('Fazendas Cadastradas') }}</h5>
                    @if(auth()->user()->hasPermission('supplier_full'))
                        <button class="btn btn-dark btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalFarm">{{ __('+ Nova Fazenda') }}</button>
                    @else
                        <button class="btn btn-dark btn-sm rounded-pill px-3 opacity-50" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-lock-fill"></i> {{ __('+ Nova Fazenda') }}</button>
                    @endif
                </div>
                @include('components.list-toolbar', [
                    'tableId' => 'supplierFarmsTable',
                    'toolbarClass' => 'px-3',
                    'searchAction' => route('registries.suppliers.index'),
                    'searchParameters' => request()->only(['filter_state', 'filter_intl', 'filter_altitude', 'filter_variety', 'filter_action']) + ['tab' => 'farms'],
                    'placeholder' => __('Nome, documento ou cidade...'),
                    'filterModal' => 'modalFilterSupplier',
                ])
                <div class="table-responsive">
                    <table id="supplierFarmsTable" data-list-table class="table table-hover align-middle">
                        <thead class="bg-light"><tr class="small text-muted text-uppercase"><th>{{ __('Fazenda') }}</th><th>{{ __('Altitude') }}</th><th>{{ __('Localização') }}</th><th class="text-end pe-4" data-list-skip>{{ __('Ações') }}</th></tr></thead>
                        <tbody>
                            @forelse($farms as $f)
                            <tr>
                                <td class="fw-bold ps-3">{{ $f->name }}</td>
                                <td data-sort-value="{{ $f->altitude }}">{{ $f->altitude }}m</td>
                                <td>{{ $f->city }}/{{ $f->state }}</td>
                                <td class="text-end pe-4">
                                    <div class="btn-group-custom">
                                        <button class="btn btn-sm btn-white border btn-action text-info shadow-sm" data-bs-toggle="modal" data-bs-target="#modalInfoFarm{{ $f->id }}"><i class="bi bi-info-circle-fill"></i></button>
                                        
                                        @if(auth()->user()->hasPermission('supplier_full'))
                                            @if(session('captured_producer_id'))
                                                <a href="{{ route('registries.suppliers.link', ['farm', $f->id]) }}" class="btn btn-sm btn-success btn-action shadow-sm text-white" title="{{ __('Vincular Produtor a esta Fazenda') }}">
                                                    <i class="bi bi-link-45deg"></i>
                                                </a>
                                            @endif
                                            <a href="{{ route('registries.suppliers.capture', ['farm', $f->id]) }}" class="btn btn-sm btn-white border btn-action shadow-sm {{ session('captured_farm_id') == $f->id ? 'bg-warning border-warning' : '' }}"><i class="bi bi-hand-index-thumb"></i></a>
                                            <form action="{{ route('registries.suppliers.inactivate', ['farm', $f->id]) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="tab" value="farms">
                                                <button type="submit" class="btn btn-sm btn-white border btn-action text-danger shadow-sm" onclick="return confirm({{ json_encode(__('Excluir?'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-trash3"></i></button>
                                            </form>
                                        @else
                                            <button class="btn btn-sm btn-white border btn-action text-muted shadow-sm" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-lock-fill"></i></button>
                                            <button class="btn btn-sm btn-white border btn-action text-muted shadow-sm" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-lock-fill"></i></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @include('registries.suppliers.partials.modal_info_farm', ['f' => $f])
                            @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">{{ __('Nenhuma fazenda encontrada.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ABA: EMPRESAS --}}
        <div class="tab-pane fade {{ $activeTab == 'companies' ? 'show active' : '' }}" id="companies" role="tabpanel">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 15px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">{{ __('Empresas / Cooperativas') }}</h5>
                    @if(auth()->user()->hasPermission('supplier_full'))
                        <button class="btn btn-dark btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalCompany">{{ __('+ Nova Empresa') }}</button>
                    @else
                        <button class="btn btn-dark btn-sm rounded-pill px-3 opacity-50" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-lock-fill"></i> {{ __('+ Nova Empresa') }}</button>
                    @endif
                </div>
                @include('components.list-toolbar', [
                    'tableId' => 'supplierCompaniesTable',
                    'toolbarClass' => 'px-3',
                    'searchAction' => route('registries.suppliers.index'),
                    'searchParameters' => request()->only(['filter_state', 'filter_intl', 'filter_altitude', 'filter_variety', 'filter_action']) + ['tab' => 'companies'],
                    'placeholder' => __('Nome, documento ou cidade...'),
                    'filterModal' => 'modalFilterSupplier',
                ])
                <div class="table-responsive">
                    <table id="supplierCompaniesTable" data-list-table class="table table-hover align-middle">
                        <thead class="bg-light"><tr class="small text-muted text-uppercase"><th>{{ __('Nome') }}</th><th>{{ __('Tipo') }}</th><th>CNPJ</th><th class="text-end pe-4" data-list-skip>{{ __('Ações') }}</th></tr></thead>
                        <tbody>
                            @forelse($companies as $c)
                            <tr>
                                <td class="fw-bold ps-3">{{ $c->name }}</td>
                                <td>{{ $c->action_type }}</td>
                                <td>{{ $c->cnpj ?? '---' }}</td>
                                <td class="text-end pe-4">
                                    <div class="btn-group-custom">
                                        <button class="btn btn-sm btn-white border btn-action text-info shadow-sm" data-bs-toggle="modal" data-bs-target="#modalInfoCompany{{ $c->id }}"><i class="bi bi-info-circle-fill"></i></button>
                                        
                                        @if(auth()->user()->hasPermission('supplier_full'))
                                            @if(session('captured_producer_id') || session('captured_farm_id'))
                                                <a href="{{ route('registries.suppliers.link', ['company', $c->id]) }}" class="btn btn-sm btn-success btn-action shadow-sm text-white" title="{{ __('Vincular Item a esta Empresa') }}">
                                                    <i class="bi bi-link-45deg"></i>
                                                </a>
                                            @endif
                                            <form action="{{ route('registries.suppliers.inactivate', ['company', $c->id]) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="tab" value="companies">
                                                <button type="submit" class="btn btn-sm btn-white border btn-action text-danger shadow-sm" onclick="return confirm({{ json_encode(__('Excluir?'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-trash3"></i></button>
                                            </form>
                                        @else
                                            <button class="btn btn-sm btn-white border btn-action text-muted shadow-sm" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})"><i class="bi bi-lock-fill"></i></button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @include('registries.suppliers.partials.modal_info_company', ['c' => $c])
                            @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">{{ __('Nenhuma empresa encontrada.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Inclusão dos Partials --}}
@include('registries.suppliers.partials.modals_create')
@include('registries.suppliers.partials.filter')

<script>
    function updateTabParam(tabName) {
        const tabs = { producers: 'producer', farms: 'farm', companies: 'company' };
        document.getElementById('modal_active_tab').value = tabName;
        document.getElementById('select_filter_type_modal').value = tabs[tabName];
        updateModalFilters();
        const url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        url.searchParams.delete('filter_type');
        window.history.pushState({}, '', url);
    }
</script>
@endsection