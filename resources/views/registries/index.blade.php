@extends('layouts.app')

@section('title', __('Central de Cadastros'))

@section('content')
<style>
    /* Estilo para os cards superiores */
    .card-modulo {
        transition: all 0.3s ease;
        border: 2px solid transparent !important;
        cursor: pointer;
        min-height: 200px;
        position: relative;
    }
    .card-modulo:not(.locked):hover {
        transform: translateY(-10px);
        border-color: var(--coffee-gold) !important;
        box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important;
    }

    /* Estilo para cards travados */
    .card-modulo.locked {
        opacity: 0.6;
        cursor: not-allowed;
        background-color: var(--q-surface, #f8f9fa);
    }

    .icon-box {
        width: 70px;
        height: 70px;
        background-color: var(--bs-body-bg, var(--coffee-cream));
        color: var(--q-coffee-ink, var(--coffee-brown));
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
        transition: all 0.3s;
    }
    .card-modulo:not(.locked):hover .icon-box {
        background-color: var(--coffee-brown);
        color: var(--coffee-gold);
    }

    .lock-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        color: var(--q-coffee-ink, var(--coffee-brown));
        font-size: 1.2rem;
    }
</style>

<div class="fade-in px-3">
    <div class="mb-5">
        <h2 class="h4 fw-bold" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Central de Cadastros') }}</h2>
        <p class="text-muted">{{ __('Gerencie os ativos, parceiros e a estrutura técnica da sua empresa.') }}</p>
    </div>

    <div class="row g-4">
        {{-- Módulo: Fornecedores --}}
        <div class="col-md-6 col-lg-3">
            @if(auth()->user()->hasPermission('supplier_full') || auth()->user()->hasPermission('supplier_view'))
                <a href="{{ route('registries.suppliers.index') }}" class="card card-modulo shadow-sm p-4 text-decoration-none text-center h-100">
            @else
                <div class="card card-modulo locked shadow-sm p-4 text-center h-100" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                    <i class="bi bi-lock-fill lock-badge"></i>
            @endif
                <div class="d-flex justify-content-center">
                    <div class="icon-box">
                        <i class="bi bi-truck fs-1"></i>
                    </div>
                </div>
                <h5 class="fw-bold text-dark">{{ __('Fornecedores') }}</h5>
                <p class="small text-muted mb-0">{{ __('Fazendas, produtores e parceiros de café verde.') }}</p>
            @if(auth()->user()->hasPermission('supplier_full') || auth()->user()->hasPermission('supplier_view'))
                </a>
            @else
                </div>
            @endif
        </div>

        {{-- Módulo: Cadastro de Amostras --}}
        <div class="col-md-6 col-lg-3">
            @if(auth()->user()->hasPermission('sample_full') || auth()->user()->hasPermission('sample_view'))
                <a href="{{ route('registries.samples.index') }}" class="card card-modulo shadow-sm p-4 text-decoration-none text-center h-100">
            @else
                <div class="card card-modulo locked shadow-sm p-4 text-center h-100" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                    <i class="bi bi-lock-fill lock-badge"></i>
            @endif
                <div class="d-flex justify-content-center">
                    <div class="icon-box">
                        <i class="bi bi-clipboard-pulse fs-1"></i>
                    </div>
                </div>
                <h5 class="fw-bold text-dark">{{ __('Cadastro de Amostras') }}</h5>
                <p class="small text-muted mb-0">{{ __('Registro, classificação e controle de amostras de café.') }}</p>
            @if(auth()->user()->hasPermission('sample_full') || auth()->user()->hasPermission('sample_view'))
                </a>
            @else
                </div>
            @endif
        </div>

        {{-- Módulo: Máquinas --}}
        <div class="col-md-6 col-lg-3">
            @if(auth()->user()->hasPermission('machine_full') || auth()->user()->hasPermission('machine_view'))
                <a href="{{ route('registries.machines.index') }}" class="card card-modulo shadow-sm p-4 text-decoration-none text-center h-100">
            @else
                <div class="card card-modulo locked shadow-sm p-4 text-center h-100" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                    <i class="bi bi-lock-fill lock-badge"></i>
            @endif
                <div class="d-flex justify-content-center">
                    <div class="icon-box">
                        <i class="bi bi-nut fs-1"></i>
                    </div>
                </div>
                <h5 class="fw-bold text-dark">{{ __('Máquinas') }}</h5>
                <p class="small text-muted mb-0">{{ __('Cadastro de Máquinas e equipamentos.') }}</p>
            @if(auth()->user()->hasPermission('machine_full') || auth()->user()->hasPermission('machine_view'))
                </a>
            @else
                </div>
            @endif
        </div>

        {{-- Módulo: Perfil Sensorial --}}
        <div class="col-md-6 col-lg-3">
            @if(auth()->user()->hasPermission('sensory_full') || auth()->user()->hasPermission('sensory_view'))
                <a href="{{ route('registries.sensory-profiles.index') }}" class="card card-modulo shadow-sm p-4 text-decoration-none text-center h-100">
            @else
                <div class="card card-modulo locked shadow-sm p-4 text-center h-100" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                    <i class="bi bi-lock-fill lock-badge"></i>
            @endif
                <div class="d-flex justify-content-center">
                    <div class="icon-box">
                        <i class="bi bi-activity fs-1"></i>
                    </div>
                </div>
                <h5 class="fw-bold text-dark">{{ __('Perfil Sensorial') }}</h5>
                <p class="small text-muted mb-0">{{ __('Notas, aromas e características técnicas dos cafés.') }}</p>
            @if(auth()->user()->hasPermission('sensory_full') || auth()->user()->hasPermission('sensory_view'))
                </a>
            @else
                </div>
            @endif
        </div>

        {{-- Módulo: Perfil de Prova SCA --}}
        <div class="col-md-6 col-lg-3">
            @if(auth()->user()->hasPermission('cupping_profile_full') || auth()->user()->hasPermission('cupping_profile_view'))
                <a href="{{ route('registries.cupping-profiles.index') }}" class="card card-modulo shadow-sm p-4 text-decoration-none text-center h-100">
            @else
                <div class="card card-modulo locked shadow-sm p-4 text-center h-100" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                    <i class="bi bi-lock-fill lock-badge"></i>
            @endif
                <div class="d-flex justify-content-center">
                    <div class="icon-box">
                        <i class="bi bi-award fs-1"></i>
                    </div>
                </div>
                <h5 class="fw-bold text-dark">{{ __('Perfil de Prova SCA') }}</h5>
                <p class="small text-muted mb-0">{{ __('Configuração de protocolos e atributos de avaliação.') }}</p>
            @if(auth()->user()->hasPermission('cupping_profile_full') || auth()->user()->hasPermission('cupping_profile_view'))
                </a>
            @else
                </div>
            @endif
        </div>

        {{-- Módulo: Equipe --}}
        <div class="col-md-6 col-lg-3">
            @if(auth()->user()->hasPermission('team_full') || auth()->user()->hasPermission('team_user_only'))
                <a href="{{ route('registries.team.index') }}" class="card card-modulo shadow-sm p-4 text-decoration-none text-center h-100">
            @else
                <div class="card card-modulo locked shadow-sm p-4 text-center h-100" onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                    <i class="bi bi-lock-fill lock-badge"></i>
            @endif
                <div class="d-flex justify-content-center">
                    <div class="icon-box">
                        <i class="bi bi-people-fill fs-1"></i>
                    </div>
                </div>
                <h5 class="fw-bold text-dark">{{ __('Equipe') }}</h5>
                <p class="small text-muted mb-0">{{ __('Gestão de colaboradores e acessos.') }}</p>
            @if(auth()->user()->hasPermission('team_full') || auth()->user()->hasPermission('team_user_only'))
                </a>
            @else
                </div>
            @endif
        </div>
    </div>
</div>
@endsection