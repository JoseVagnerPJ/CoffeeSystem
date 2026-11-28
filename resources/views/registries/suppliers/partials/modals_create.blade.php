{{-- MODAL CADASTRO: PRODUTOR --}}
<div class="modal fade" id="modalProducer" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('registries.suppliers.storeProducer') }}" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            @csrf
            <div class="modal-header border-0 bg-light rounded-top">
                <h5 class="fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Novo Produtor (Pessoa)') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="info-label">{{ __('Nome Completo') }}</label>
                        <input type="text" name="name" class="form-control shadow-sm" placeholder="{{ __('Ex: Carlos Oliveira') }}" required>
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
<div class="modal fade" id="modalFarm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('registries.suppliers.storeFarm') }}" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            @csrf
            <div class="modal-header border-0 bg-light rounded-top">
                <h5 class="fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Nova Fazenda (Origem)') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="info-label">{{ __('Nome da Fazenda') }}</label>
                        <input type="text" name="name" class="form-control shadow-sm" placeholder="{{ __('Ex: Fazenda Ondas da Mantiqueira') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="info-label">{{ __('Altitude (m)') }}</label>
                        <div class="input-group shadow-sm">
                            <input type="number" name="altitude" class="form-control" placeholder="1200" required>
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
<div class="modal fade" id="modalCompany" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('registries.suppliers.storeCompany') }}" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            @csrf
            <div class="modal-header border-0 bg-light rounded-top">
                <h5 class="fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Nova Empresa / Cooperativa') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="info-label">{{ __('Razão Social / Nome') }}</label>
                        <input type="text" name="name" class="form-control shadow-sm" placeholder="{{ __('Ex: Cooperativa Cocarive') }}" required>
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
});

/**
 * Alterna a visibilidade dos campos de endereço entre Nacional e Internacional.
 */
function toggleLocale(type) {
    const isChecked = document.getElementById('checkInternacional' + type).checked;
    const camposBrasil = document.getElementById('camposBrasil' + type);
    const camposExterior = document.getElementById('camposExterior' + type);

    if (isChecked) {
        camposBrasil.classList.add('d-none');
        camposExterior.classList.remove('d-none');
        camposBrasil.querySelectorAll('input').forEach(i => i.value = '');
    } else {
        camposBrasil.classList.remove('d-none');
        camposExterior.classList.add('d-none');
        camposExterior.querySelectorAll('input').forEach(i => i.value = '');
    }
}
</script>