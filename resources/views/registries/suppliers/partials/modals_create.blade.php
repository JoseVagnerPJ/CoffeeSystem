{{-- MODAL CADASTRO: PRODUTOR --}}
<div class="modal" id="modalProducer" tabindex="-1" aria-hidden="true" aria-labelledby="supplierProducerFormTitle">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('registries.suppliers.storeProducer') }}" method="POST" data-supplier-form="Producer" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            @csrf
            <input type="hidden" name="_method" value="PATCH" disabled>
            <div class="modal-header border-0 bg-light rounded-top">
                <h5 class="fw-bold mb-0" id="supplierProducerFormTitle" data-edit-title="{{ __('Editar produtor') }}" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Novo Produtor (Pessoa)') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger d-none" role="alert" tabindex="-1" data-supplier-error></div>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="info-label" for="supplierProducerName">{{ __('Nome Completo') }}</label>
                        <input type="text" id="supplierProducerName" name="name" class="form-control shadow-sm" placeholder="{{ __('Ex: Carlos Oliveira') }}" maxlength="255" required>
                    </div>
                    <div class="col-md-6">
                        <label class="info-label">CPF</label>
                        <input type="text" name="cpf" id="cpf_producer" class="form-control shadow-sm" placeholder="000.000.000-00">
                    </div>
                    <div class="col-md-6">
                        <label class="info-label">{{ __('Contato / WhatsApp') }}</label>
                        <input type="text" name="contact" id="phone_producer" class="form-control shadow-sm" placeholder="(35) 99999-0000">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 p-4">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                <button type="submit" class="btn btn-dark rounded-pill px-4 fw-bold" style="background: var(--coffee-brown);">{{ __('SALVAR PRODUTOR') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL CADASTRO: FAZENDA --}}
<div class="modal" id="modalFarm" tabindex="-1" aria-hidden="true" aria-labelledby="supplierFarmFormTitle">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('registries.suppliers.storeFarm') }}" method="POST" data-supplier-form="Farm" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            @csrf
            <input type="hidden" name="_method" value="PATCH" disabled>
            <div class="modal-header border-0 bg-light rounded-top">
                <h5 class="fw-bold mb-0" id="supplierFarmFormTitle" data-edit-title="{{ __('Editar fazenda') }}" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Nova Fazenda (Origem)') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger d-none" role="alert" tabindex="-1" data-supplier-error></div>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="info-label" for="supplierFarmName">{{ __('Nome da Fazenda') }}</label>
                        <input type="text" id="supplierFarmName" name="name" class="form-control shadow-sm" placeholder="{{ __('Ex: Fazenda Ondas da Mantiqueira') }}" maxlength="255" required>
                    </div>
                    <div class="col-md-4">
                        <label class="info-label">{{ __('Altitude (m)') }}</label>
                        <div class="input-group shadow-sm">
                            <input type="number" name="altitude" class="form-control" placeholder="1200" step="0.01" required>
                            <span class="input-group-text bg-white">m</span>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <label class="info-label text-primary">{{ __('Variedades Cultivadas (Tags)') }}</label>
                        <input type="text" name="varieties_tags" class="form-control shadow-sm" placeholder="{{ __('Ex: Geisha, Bourbon Amarelo, Catuaí 144') }}">
                        <small class="text-muted" style="font-size: 0.7rem;">{{ __('Use vírgulas para separar as variedades.') }}</small>
                    </div>

                    <div class="col-12"><hr class="my-2 opacity-10"></div>

                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_international" value="0">
                            <input class="form-check-input" type="checkbox" id="checkInternacionalFarm" name="is_international" value="1" onchange="toggleLocale('Farm')">
                            <label class="form-check-label fw-bold" for="checkInternacionalFarm">{{ __('Esta fazenda é fora do Brasil?') }}</label>
                        </div>
                    </div>

                    {{-- Localização Brasil --}}
                    <div id="camposBrasilFarm" class="row g-3 m-0 p-0">
                        <div class="col-md-8">
                            <label class="info-label">{{ __('Cidade') }}</label>
                            <input type="text" name="city" class="form-control shadow-sm" placeholder="{{ __('Ex: Carmo de Minas') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="info-label">{{ __('Estado (UF)') }}</label>
                            <input type="text" name="state" class="form-control shadow-sm" placeholder="MG" maxlength="2">
                        </div>
                    </div>

                    {{-- Localização Exterior --}}
                    <div id="camposExteriorFarm" class="row g-3 m-0 p-0 d-none">
                        <div class="col-md-4">
                            <label class="info-label">{{ __('País') }}</label>
                            <input type="text" name="country" class="form-control shadow-sm" placeholder="{{ __('Ex: Etiópia') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="info-label">{{ __('Distrito / Região') }}</label>
                            <input type="text" name="district" class="form-control shadow-sm" placeholder="{{ __('Ex: Sidamo') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="info-label">{{ __('Cidade') }}</label>
                            <input type="text" name="city_ext" class="form-control shadow-sm" placeholder="{{ __('Ex: Yirgacheffe') }}">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 p-4">
                <button type="submit" class="btn btn-dark px-4 rounded-pill fw-bold" style="background: var(--coffee-brown);">{{ __('SALVAR FAZENDA') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL CADASTRO: EMPRESA --}}
<div class="modal" id="modalCompany" tabindex="-1" aria-hidden="true" aria-labelledby="supplierCompanyFormTitle">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('registries.suppliers.storeCompany') }}" method="POST" data-supplier-form="Company" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            @csrf
            <input type="hidden" name="_method" value="PATCH" disabled>
            <div class="modal-header border-0 bg-light rounded-top">
                <h5 class="fw-bold mb-0" id="supplierCompanyFormTitle" data-edit-title="{{ __('Editar empresa') }}" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Nova Empresa / Cooperativa') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger d-none" role="alert" tabindex="-1" data-supplier-error></div>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="info-label" for="supplierCompanyName">{{ __('Razão Social / Nome') }}</label>
                        <input type="text" id="supplierCompanyName" name="name" class="form-control shadow-sm" placeholder="{{ __('Ex: Cooperativa Cocarive') }}" maxlength="150" required>
                    </div>
                    <div class="col-md-4">
                        <label class="info-label">{{ __('Tipo de Atuação') }}</label>
                        <select name="action_type" class="form-select shadow-sm">
                            <option value="Cooperativa">{{ __('Cooperativa') }}</option>
                            <option value="Exportadora">{{ __('Exportadora') }}</option>
                            <option value="Distribuidora">{{ __('Distribuidora') }}</option>
                            <option value="Fazenda Independente">{{ __('Fazenda Independente') }}</option>
                            <option value="Outros">{{ __('Outros') }}</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="info-label">{{ __('CNPJ (Opcional)') }}</label>
                        <input type="text" name="cnpj" id="cnpj_company" class="form-control shadow-sm" placeholder="00.000.000/0000-00">
                    </div>
                    <div class="col-md-6">
                        <label class="info-label">{{ __('Telefone Principal') }}</label>
                        <input type="text" name="contact" id="phone_company" class="form-control shadow-sm" placeholder="(00) 00000-0000)">
                    </div>

                    <div class="col-12"><hr class="my-2 opacity-10"></div>

                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_international" value="0">
                            <input class="form-check-input" type="checkbox" id="checkInternacionalCompany" name="is_international" value="1" onchange="toggleLocale('Company')">
                            <label class="form-check-label fw-bold" for="checkInternacionalCompany">{{ __('Empresa fora do Brasil?') }}</label>
                        </div>
                    </div>

                    {{-- Endereço Empresa BR --}}
                    <div id="camposBrasilCompany" class="row g-3 m-0 p-0">
                        <div class="col-md-9">
                            <label class="info-label">{{ __('Cidade') }}</label>
                            <input type="text" name="city" class="form-control shadow-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="info-label">UF</label>
                            <input type="text" name="state" class="form-control shadow-sm" maxlength="2">
                        </div>
                    </div>

                    {{-- Endereço Empresa Exterior --}}
                    <div id="camposExteriorCompany" class="row g-3 m-0 p-0 d-none">
                        <div class="col-md-6">
                            <label class="info-label">{{ __('País') }}</label>
                            <input type="text" name="country" class="form-control shadow-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="info-label">{{ __('Cidade') }}</label>
                            <input type="text" name="city_ext" class="form-control shadow-sm">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 p-4">
                <button type="submit" class="btn btn-dark px-4 rounded-pill fw-bold" style="background: var(--coffee-brown);">{{ __('SALVAR EMPRESA') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
/**
 * Máscaras de Input (CPF, CNPJ e Telefone)
 */
document.addEventListener('DOMContentLoaded', function() {
    
    // Máscara CPF: 000.000.000-00
    const maskCPF = (el) => {
        el.addEventListener('input', e => {
            let v = e.target.value.replace(/\D/g, '');
            if (v.length > 11) v = v.slice(0, 11);
            v = v.replace(/(\d{3})(\d)/, '$1.$2');
            v = v.replace(/(\d{3})(\d)/, '$1.$2');
            v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            e.target.value = v;
        });
    };

    // Máscara CNPJ: 00.000.000/0000-00
    const maskCNPJ = (el) => {
        el.addEventListener('input', e => {
            let v = e.target.value.replace(/\D/g, '');
            if (v.length > 14) v = v.slice(0, 14);
            v = v.replace(/^(\d{2})(\d)/, '$1.$2');
            v = v.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
            v = v.replace(/\.(\d{3})(\d)/, '.$1/$2');
            v = v.replace(/(\d{4})(\d)/, '$1-$2');
            e.target.value = v;
        });
    };

    // Máscara Telefone: (00) 00000-0000
    const maskPhone = (el) => {
        el.addEventListener('input', e => {
            let v = e.target.value.replace(/\D/g, '');
            if (v.length > 11) v = v.slice(0, 11);
            v = v.replace(/^(\d{2})(\d)/g, '($1) $2');
            v = v.replace(/(\d{5})(\d)/, '$1-$2');
            e.target.value = v;
        });
    };

    // Aplicando aos IDs
    const cpfInput = document.getElementById('cpf_producer');
    const cnpjInput = document.getElementById('cnpj_company');
    const phoneProd = document.getElementById('phone_producer');
    const phoneComp = document.getElementById('phone_company');

    if(cpfInput) maskCPF(cpfInput);
    if(cnpjInput) maskCNPJ(cnpjInput);
    if(phoneProd) maskPhone(phoneProd);
    if(phoneComp) maskPhone(phoneComp);

    document.querySelectorAll('[data-supplier-form]').forEach(form => {
        const title = form.querySelector('[data-edit-title]');
        const createTitle = title.textContent;
        const createAction = form.getAttribute('action');
        const method = form.elements.namedItem('_method');
        const warning = form.querySelector('[data-supplier-error]');
        const submitButton = form.querySelector('button[type="submit"]');

        form.closest('.modal').addEventListener('show.bs.modal', event => {
            const trigger = event.relatedTarget?.dataset;
            const editing = Boolean(trigger?.supplierEdit);
            form.querySelector('[data-saved-action-type]')?.remove();
            form.reset();
            method.disabled = !editing;
            form.setAttribute('action', editing ? trigger.supplierEdit : createAction);
            title.textContent = editing ? title.dataset.editTitle + ' #' + trigger.supplierId : createTitle;
            warning.classList.add('d-none');

            if (editing) {
                const values = JSON.parse(trigger.supplierValues);
                const international = [true, 1, '1'].includes(values.is_international);
                for (const [field, value] of Object.entries(values)) {
                    const input = field === 'is_international'
                        ? form.querySelector('[name="is_international"][type="checkbox"]')
                        : form.elements.namedItem(field === 'city' && international ? 'city_ext' : field);
                    if (!input) continue;
                    if (input.type === 'checkbox') {
                        input.checked = international;
                    } else if (input.tagName === 'SELECT' && !Array.from(input.options).some(option => option.value === value)) {
                        const option = new Option(value ?? @json(__('Não informado')), value ?? '');
                        option.dataset.savedActionType = '';
                        input.add(option);
                        option.selected = true;
                    } else {
                        input.value = value ?? '';
                    }
                }
            }
            if (form.dataset.supplierForm !== 'Producer') toggleLocale(form.dataset.supplierForm);
        });

        form.addEventListener('submit', async event => {
            if (method.disabled) return;
            event.preventDefault();
            if (submitButton.disabled) return;

            submitButton.disabled = true;
            warning.classList.add('d-none');
            const saveError = @json(__('Não foi possível salvar o fornecedor.'));
            try {
                const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form) });
                const result = await response.json();
                if (response.ok && result.redirect) {
                    window.location.assign(result.redirect);
                    return;
                }
                warning.textContent = result.errors ? Object.values(result.errors).flat().join(' ') : saveError;
            } catch {
                warning.textContent = saveError;
            } finally {
                submitButton.disabled = false;
            }
            warning.classList.remove('d-none');
            warning.focus();
        });
    });
});

/**
 * Alterna a visibilidade dos campos de endereço entre Nacional e Internacional.
 */
function toggleLocale(type) {
    const isChecked = document.getElementById('checkInternacional' + type).checked;
    const camposBrasil = document.getElementById('camposBrasil' + type);
    const camposExterior = document.getElementById('camposExterior' + type);

    camposBrasil.classList.toggle('d-none', isChecked);
    camposExterior.classList.toggle('d-none', !isChecked);
    camposBrasil.querySelectorAll('input').forEach(input => input.disabled = isChecked);
    camposExterior.querySelectorAll('input').forEach(input => input.disabled = !isChecked);
}
</script>
