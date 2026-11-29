@extends('layouts.app')

@section('title', __('Gestão Master - Empresas'))

@section('content')
<div class="container-fluid">

    {{-- AVISO DE SUCESSO / ERRO NO TOPO --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px;">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill fs-4 me-3"></i>
                <div>
                    <strong>{{ __('Sucesso!') }}</strong> {{ session('success') }}
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Cabeçalho com Título e Botão de Ação --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">
                <i class="bi bi-building-gear me-2"></i> {{ __('Empresas Cadastradas') }}
            </h2>
            <p class="text-muted small mb-0">{{ __('Controle de terminais e unidades ativas no sistema.') }}</p>
        </div>
        
        <button type="button" class="btn btn-dark shadow-sm px-4 fw-bold" 
                style="background-color: var(--coffee-brown); border-color: var(--coffee-gold); border-radius: 10px;"
                data-bs-toggle="modal" data-bs-target="#modalCreateCompany">
            <i class="bi bi-plus-circle me-2"></i> {{ __('Nova Empresa') }}
        </button>
    </div>

    {{-- Tabela de Gestão Master --}}
    <div class="card border-0 shadow-sm" style="border-radius: 15px;">
        <div class="card-body p-0">
            @include('components.list-toolbar', [
                'tableId' => 'masterCompaniesTable',
                'toolbarClass' => 'px-3 pt-3',
            ])
            <div class="table-responsive">
                <table id="masterCompaniesTable" data-list-table class="table table-hover align-middle mb-0">
                    <thead style="background-color: var(--coffee-gold-light);">
                        <tr>
                            <th class="ps-4 py-3 text-center" style="width: 70px;">ID</th>
                            <th class="py-3" style="width: 80px;" data-list-skip>Logo</th>
                            <th class="py-3">{{ __('Razão Social / CNPJ') }}</th>
                            <th class="py-3 text-center">{{ __('Usuários') }}</th>
                            <th class="py-3 text-center">{{ __('Data Cadastro') }}</th>
                            <th class="py-3 text-center">{{ __('Status') }}</th>
                            <th class="py-3 text-center">{{ __('Último Pagamento') }}</th>
                            <th data-list-skip class="py-3 text-end pe-4">{{ __('Ações') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($companies as $company)
                        <tr>
                            <td class="ps-4 text-center text-muted fw-bold">
                                #{{ str_pad($company->id, 2, '0', STR_PAD_LEFT) }}
                            </td>

                            <td>
                                <div class="rounded-circle border d-flex align-items-center justify-content-center shadow-sm" 
                                     style="width: 48px; height: 48px; background-color: var(--q-surface, white); overflow: hidden;">
                                    @if($company->logo)
                                        <img src="{{ asset('storage/' . $company->logo) }}" class="w-100 h-100" style="object-fit: cover;">
                                    @else
                                        <i class="bi bi-building text-muted fs-4"></i>
                                    @endif
                                </div>
                            </td>

                            <td>
                                <div class="fw-bold" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ $company->name }}</div>
                                <small class="text-muted">
                                    {{ preg_replace("/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/", "$1.$2.$3/$4-$5", $company->cnpj) }}
                                </small>
                            </td>

                            <td class="text-center">
                                <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                                    <i class="bi bi-people-fill me-1 text-primary"></i> 
                                    {{ $company->users_count ?? 0 }}
                                </span>
                            </td>

                            <td class="text-center" data-sort-value="{{ $company->created_at->timestamp }}">
                                <div class="d-flex flex-column">
                                    <span class="text-muted small fw-bold">
                                        <i class="bi bi-calendar3 me-1"></i> {{ \App\Support\OperationalTime::local($company->created_at)->format(__('d/m/Y')) }}
                                    </span>
                                    <span class="text-muted" style="font-size: 0.75rem;">
                                        <i class="bi bi-clock me-1"></i> {{ \App\Support\OperationalTime::local($company->created_at)->format('H:i:s') }}
                                    </span>
                                </div>
                            </td>

                            <td class="text-center">
                                <span class="badge {{ $company->is_active ? 'bg-success' : 'bg-danger' }} opacity-75 px-3">
                                    {{ $company->is_active ? __('Ativa') : __('Inativa') }}
                                </span>
                            </td>

                            <td class="text-center" data-sort-value="{{ $company->last_payment_date?->timestamp }}">
                                @if(isset($company->last_payment_date))
                                    <span class="text-success small fw-bold">
                                        <i class="bi bi-calendar-check me-1"></i>
                                        {{ \Carbon\Carbon::parse($company->last_payment_date)->format(__('d/m/Y')) }}
                                    </span>
                                @else
                                    <span class="text-muted small italic">---</span>
                                @endif
                            </td>

                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <button type="button" 
                                            class="btn btn-sm btn-success px-3 shadow-sm" 
                                            onclick="openPaymentModal('{{ route('master.companies.payment', $company->id) }}', '{{ $company->name }}')"
                                            title="{{ __('Registrar Pagamento') }}">
                                        <i class="bi bi-currency-dollar"></i>
                                    </button>

                                    <form action="{{ route('master.companies.toggle', $company->id) }}" 
                                          method="POST" 
                                          onsubmit="return confirm({{ json_encode(__($company->is_active ? 'Suspender o acesso da empresa ":name"?' : 'Liberar o acesso da empresa ":name"?', ['name' => $company->name]), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                        @csrf 
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $company->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} px-3 shadow-sm" 
                                                title="{{ $company->is_active ? __('Suspender Acesso') : __('Liberar Acesso') }}">
                                            <i class="bi bi-{{ $company->is_active ? 'lock-fill' : 'unlock-fill' }}"></i>
                                        </button>
                                    </form>

                                    <button type="button" 
                                            class="btn btn-sm btn-outline-primary px-3 shadow-sm" 
                                            onclick="loadAndOpenViewModal('{{ $company->id }}')" 
                                            title="{{ __('Visualizar Detalhes') }}">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('superadmin.companies.partials.modal_create_main_company')
@include('superadmin.companies.partials.modal_payment')
@include('superadmin.companies.partials.modal_view_main_company')

@endsection

@push('scripts')
<script>
async function loadAndOpenViewModal(id) {
    try {
        const url = "{{ route('master.companies.json', ':id', false) }}".replace(':id', id);
        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        if (!response.ok) throw new Error('Empresa não encontrada');
        const data = await response.json();
        openViewModal(data);
    } catch (error) {
        console.error('Erro ao carregar:', error);
        alert(@json(__('Erro ao carregar dados da empresa.')));
    }
}

function openViewModal(data) {
    const form = document.getElementById('formUpdateCompany');
    form.reset();
    form.querySelector('[data-company-errors]').classList.add('d-none');
    disableEditMode();
    const baseUrl = "{{ route('master.companies.update', ':id', false) }}";
    form.action = baseUrl.replace(':id', data.id);
    document.getElementById('viewCompanyNameTitle').innerText = data.name;
    document.getElementById('viewNameInput').value = data.name;
    document.getElementById('viewCompanyCooperative').value = data.is_cooperative ? '1' : '0';
    document.getElementById('viewId').innerText = `#${String(data.id).padStart(2, '0')}`;
    document.getElementById('viewCnpj').innerText = data.cnpj;
    
    document.getElementById('viewCreatedAt').innerText = data.created_at;
    
    const img = document.getElementById('viewLogoPreview');
    const icon = document.getElementById('viewLogoIcon');
    if (data.logo) {
        img.src = '/storage/' + data.logo;
        img.style.display = 'block';
        icon.style.display = 'none';
    } else {
        img.style.display = 'none';
        icon.style.display = 'block';
    }

    form.querySelectorAll('[data-module]').forEach(input => {
        input.checked = data.modules_active.includes(input.dataset.module);
    });
    syncRoastingSubmodules(form);

    const historyBody = document.getElementById('viewPaymentHistory');
    historyBody.innerHTML = '';
    if (data.payments && data.payments.length > 0) {
        data.payments.forEach(p => {
            historyBody.innerHTML += `
                <tr>
                    <td class="ps-3 py-2 text-muted fw-medium border-0">${p.date}</td>
                    <td class="text-end pe-3 py-2 fw-bold text-success border-0">R$ ${p.amount}</td>
                </tr>`;
        });
    } else {
        historyBody.innerHTML = '<tr><td colspan="2" class="text-center py-4 text-muted border-0">Sem registros.</td></tr>';
    }

    const modalEl = document.getElementById('modalViewCompany');
    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
    modalInstance.show();
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.getElementById('viewLogoPreview');
            const icon = document.getElementById('viewLogoIcon');
            img.src = e.target.result;
            img.style.display = 'block';
            icon.style.display = 'none';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function enableEditMode() {
    document.getElementById('viewNameInput').readOnly = false;
    document.getElementById('viewNameInput').classList.replace('bg-light', 'bg-white');
    document.querySelectorAll('#formUpdateCompany [data-module], #viewCompanyCooperative').forEach(el => el.disabled = false);
    document.getElementById('btnEditCompany').classList.add('d-none');
    document.getElementById('btnSaveCompany').classList.remove('d-none');
    document.querySelectorAll('.edit-field').forEach(el => el.classList.remove('d-none'));
}

function disableEditMode() {
    const nameInput = document.getElementById('viewNameInput');
    if(nameInput) {
        nameInput.readOnly = true;
        nameInput.classList.replace('bg-white', 'bg-light');
    }
    document.querySelectorAll('#formUpdateCompany [data-module], #viewCompanyCooperative').forEach(el => el.disabled = true);
    document.getElementById('btnEditCompany').classList.remove('d-none');
    document.getElementById('btnSaveCompany').classList.add('d-none');
    document.querySelectorAll('.edit-field').forEach(el => el.classList.add('d-none'));
}

function syncRoastingSubmodules(form, parentChanged = false) {
    const roasting = form.querySelector('[data-module="roasting"]');
    const submodules = form.querySelector('[data-roasting-submodules]');

    submodules.disabled = !roasting.checked;
    if (parentChanged || !roasting.checked) {
        submodules.querySelectorAll('[data-module]').forEach(input => {
            input.checked = roasting.checked;
        });
    }
}

document.querySelectorAll('[data-company-form]').forEach(form => {
    const warning = form.querySelector('[data-company-errors]');
    const submit = form.querySelector('button[type="submit"]');
    const saveError = @json(__('Não foi possível salvar a empresa.'));

    form.querySelector('[data-module="roasting"]').addEventListener('change', () => syncRoastingSubmodules(form, true));
    form.closest('.modal').addEventListener('show.bs.modal', () => {
        warning.classList.add('d-none');
        syncRoastingSubmodules(form);
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;

        warning.classList.add('d-none');
        submit.disabled = true;

        function showErrors(messages) {
            const items = messages.map(message => {
                const item = document.createElement('div');
                item.textContent = message;
                return item;
            });
            warning.replaceChildren(...items);
            warning.classList.remove('d-none');
            warning.focus();
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' }
            });
            if (response.status === 422) {
                const result = await response.json();
                showErrors(Object.values(result.errors).flat());
                return;
            }
            if (response.status === 419) {
                showErrors([@json(__('Sua sessão expirou. Atualize a página e tente salvar novamente.'))]);
                return;
            }
            if (!response.ok) {
                showErrors([`${saveError} (HTTP ${response.status})`]);
                return;
            }
            const result = await response.json();
            if (!result.redirect) {
                showErrors([saveError]);
                return;
            }
            window.location.assign(result.redirect);
        } catch {
            showErrors([saveError]);
        } finally {
            submit.disabled = false;
        }
    });
});
</script>
@endpush
