@php
    $workspaces = \App\Support\WorkModule::OPTIONS;
    $roasting = \App\Support\WorkModule::ROASTING;
    $options = \App\Support\WorkModule::ROASTING_SUBMODULES;
@endphp

<fieldset class="mb-4">
    <legend class="fs-6 fw-bold mb-3">
        <i class="bi bi-grid me-1" aria-hidden="true"></i>{{ __('Módulos do Sistema') }}
    </legend>

    <div class="border rounded-3 p-3 mb-2">
        @include('superadmin.companies.partials.module_switch', [
            'key' => $roasting, 'option' => $workspaces[$roasting], 'checked' => !$readOnly,
        ])
        <fieldset class="border-start ps-3 ms-2 mt-2 d-flex flex-column gap-2" data-roasting-submodules
                  aria-label="{{ __('Submódulos da Torrefação') }}">
            @foreach($options as $key => $option)
                @include('superadmin.companies.partials.module_switch', ['checked' => !$readOnly])
            @endforeach
            <p class="form-text mt-0 mb-0">{{ __('Estoque Verde e Gestão de Torras devem ser ativados ou desativados juntos.') }}</p>
        </fieldset>
    </div>

    <div class="row g-2">
        @foreach(\Illuminate\Support\Arr::except($workspaces, [$roasting]) as $key => $option)
            <div class="col-sm-6">
                <div class="border rounded-3 px-3 py-2 h-100">
                    @include('superadmin.companies.partials.module_switch', [
                        'checked' => !$readOnly && $key === \App\Support\WorkModule::LABORATORY,
                    ])
                </div>
            </div>
        @endforeach
    </div>
</fieldset>
