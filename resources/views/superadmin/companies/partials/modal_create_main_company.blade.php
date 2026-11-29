<div class="modal fade" id="modalCreateCompany" tabindex="-1" aria-labelledby="modalCreateCompanyLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow" style="border-radius: 15px;">
            <div class="modal-header border-0 ps-4 pt-4">
                <h5 class="modal-title fw-bold" id="modalCreateCompanyLabel" style="color: var(--q-coffee-ink, var(--coffee-brown));">
                    <i class="bi bi-plus-circle me-2"></i> {{ __('Cadastrar Nova Empresa') }}
                </h5>
                <button type="button" class="btn-close me-2" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="{{ route('master.companies.store', [], false) }}" method="POST" enctype="multipart/form-data" autocomplete="off" data-company-form class="d-flex flex-column overflow-hidden">
                @csrf
                <div class="modal-body px-4">
                    <div class="alert alert-danger d-none" role="alert" tabindex="-1" data-company-errors></div>
                    {{-- RAZÃO SOCIAL --}}
                    <div class="mb-3">
                        <label for="name" class="form-label small fw-bold">{{ __('Razão Social / Nome Fantasia') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control border-0 bg-light py-2 shadow-sm" id="name" name="name" required placeholder="{{ __('Ex: Cafés do Brasil LTDA') }}">
                    </div>

                    {{-- CNPJ COM MÁSCARA --}}
                    <div class="mb-3">
                        <label for="cnpj_mask" class="form-label small fw-bold">CNPJ <span class="text-danger">*</span></label>
                        <input type="text" class="form-control border-0 bg-light py-2 shadow-sm" id="cnpj_mask" name="cnpj" required 
                               placeholder="00.000.000/0000-00" maxlength="18">
                        <div class="form-text small">{{ __('Apenas números ou com máscara.') }}</div>
                    </div>

                    @include('superadmin.companies.partials.cooperative_field', ['id' => 'createCompanyCooperative', 'readOnly' => false])

                    {{-- LOGO --}}
                    <div class="mb-4">
                        <label for="logo" class="form-label small fw-bold">{{ __('Logo da Empresa') }}</label>
                        <div class="input-group">
                            <input type="file" class="form-control border-0 bg-light shadow-sm" id="logo" name="logo" accept="image/*">
                        </div>
                        <div class="form-text small">{{ __('Tamanho máximo recomendado: 2MB.') }}</div>
                    </div>

                    <hr class="opacity-10 my-4">

                    @include('superadmin.companies.partials.module_settings', ['prefix' => 'create', 'readOnly' => false])

                    {{-- AVISO SOBRE USUÁRIO --}}
                    <div class="mt-4 p-2 bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded text-center">
                        <small class="text-dark" style="font-size: 0.75rem;">
                            <i class="bi bi-info-circle-fill me-1"></i> 
                            {{ __('O usuário') }} <strong>zevagner</strong> {{ __('será criado automaticamente para esta empresa.') }}
                        </small>
                    </div>
                </div>

                <div class="modal-footer border-0 pb-4 px-4 mt-2 justify-content-between">
                    <button type="button" class="btn btn-outline-secondary fw-bold px-4 shadow-sm" data-bs-dismiss="modal" style="border-radius: 8px;">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn btn-dark fw-bold px-4 shadow-sm" style="background-color: var(--coffee-brown); border-color: var(--coffee-gold); border-radius: 8px;">
                        <i class="bi bi-check-lg me-1"></i> {{ __('Finalizar Cadastro') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('cnpj_mask').addEventListener('input', function (e) {
    let value = e.target.value.replace(/\D/g, ''); // Remove tudo que não é dígito
    
    if (value.length > 14) value = value.slice(0, 14); // Limita a 14 dígitos

    // Aplica a máscara dinamicamente
    if (value.length <= 2) {
        e.target.value = value;
    } else if (value.length <= 5) {
        e.target.value = value.replace(/^(\d{2})(\d)/, '$1.$2');
    } else if (value.length <= 8) {
        e.target.value = value.replace(/^(\d{2})(\d{3})(\d)/, '$1.$2.$3');
    } else if (value.length <= 12) {
        e.target.value = value.replace(/^(\d{2})(\d{3})(\d{3})(\d)/, '$1.$2.$3/$4');
    } else {
        e.target.value = value.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d)/, '$1.$2.$3/$4-$5');
    }
});
</script>
