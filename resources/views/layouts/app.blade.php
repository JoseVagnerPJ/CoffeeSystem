<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="{{ $interfaceTheme ?? 'light' }}" data-interface-palette="{{ $interfacePalette ?? 'light' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.browser-timezone')

    @auth
    <script>
        try {
            document.documentElement.classList.toggle('sidebar-collapsed', localStorage.getItem('q-grader-sidebar-collapsed') === 'true');
        } catch (error) {
            // O menu continua funcionando quando o navegador bloqueia o armazenamento.
        }
    </script>
    @endauth
    
    {{-- ÍCONE DO NAVEGADOR (FAVICON) --}}
    <link rel="icon" type="image/png" href="{{ asset('flavicon.png') }}">
    <title>@yield('title') | Q-Grader</title>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    @if(app()->getLocale() === 'pt_BR')
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>
        <script>if (window.jQuery?.fn.select2) jQuery.fn.select2.defaults.set('language', 'pt-BR');</script>
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        :root { --coffee-brown: var(--q-nav, #3e2723); --coffee-gold: var(--q-nav-accent, #c0a16b); --coffee-cream: #f4f1ea; --coffee-text: #5d4037; --coffee-white: #ffffff; --coffee-gold-light: var(--q-nav-text, #e8e0d5); --sidebar-width: 216px; --sidebar-transition: 280ms cubic-bezier(0.22, 1, 0.36, 1); }
        body { background-color: var(--q-page-bg, var(--coffee-cream)); color: var(--q-coffee-ink, var(--coffee-text)); font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        
        .navbar-top { background-color: var(--coffee-brown); border-bottom: 2px solid var(--coffee-gold); min-height: 55px; }
        .sidebar { position: fixed; top: 55px; bottom: 0; left: 0; z-index: 1000; width: var(--sidebar-width); background-color: var(--coffee-brown); padding: 0; display: flex; flex-direction: column; overflow: hidden auto; }
        .sidebar { scrollbar-width: thin; scrollbar-color: rgba(255, 255, 255, 0.3) transparent; }
        
        .nav-link { color: #cfd8dc; padding: 10px 20px; transition: 0.3s; border-left: 4px solid transparent; text-decoration: none; display: block; font-size: 0.9rem; }
        .nav-link:hover, .nav-link.active { color: var(--coffee-gold); background-color: rgba(255,255,255,0.05); border-left: 4px solid var(--coffee-gold); }

        .sidebar-toggle {
            display: inline-grid;
            place-items: center;
            width: 40px;
            height: 40px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--coffee-gold-light);
            transition: color 160ms ease, background-color 160ms ease;
        }
        .sidebar-toggle:hover { background-color: rgba(255,255,255,0.08); color: var(--coffee-gold); }
        .sidebar-toggle-bars { display: grid; gap: 4px; }
        .sidebar-toggle-bars span { width: 18px; height: 2px; border-radius: 2px; background: currentColor; }
        .sidebar-toggle:focus-visible,
        .sidebar-item:focus-visible { outline: 2px solid var(--coffee-gold); outline-offset: -3px; }

        .sidebar-modules {
            margin: 12px 8px 4px;
            padding: 4px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.06);
        }
        .sidebar-modules .sidebar-heading { height: 28px; padding-inline: 7px; }
        .sidebar-modules .sidebar-heading .sidebar-label { opacity: 0.85; }
        .sidebar-module.sidebar-item {
            min-height: 36px;
            padding-inline: 6px;
            overflow: hidden;
            border: 1px solid transparent;
            border-radius: 7px;
            background: transparent;
            color: var(--coffee-gold-light);
            font-size: 0.875rem;
            font-weight: 600;
            text-align: left;
            transition: background-color 160ms ease, border-color 160ms ease, color 160ms ease;
        }
        .sidebar-module.sidebar-item:hover { background: rgba(255, 255, 255, 0.08); }
        .sidebar-module.sidebar-item[aria-current] {
            border-color: var(--coffee-gold);
            background: rgba(255, 255, 255, 0.12);
            color: var(--coffee-gold);
        }
        .sidebar-module-chevron {
            margin-inline-start: auto;
            padding-inline: 3px;
            font-size: 0.7rem;
            transition: transform 180ms ease;
        }
        .sidebar-module[aria-expanded="true"] .sidebar-module-chevron { transform: rotate(180deg); }
        .sidebar-module-panel {
            display: grid;
            grid-template-rows: 1fr;
            transition: grid-template-rows 220ms ease;
        }
        .sidebar-module-panel[inert] { grid-template-rows: 0fr; }
        .sidebar-module-panel-content { overflow: hidden; }
        .sidebar-module-panel .nav {
            margin: 4px 0 4px 14px;
            padding-inline-start: 5px;
            border-inline-start: 1px solid rgba(255, 255, 255, 0.2);
        }
        .sidebar-module-panel .nav-link {
            min-height: 34px;
            padding-inline: 4px;
            overflow: hidden;
            border: 0;
            border-radius: 6px;
            font-size: 0.82rem;
        }
        .sidebar-module-empty {
            margin: 0;
            padding: 8px 10px 8px 20px;
            color: var(--coffee-gold-light);
            font-size: 0.75rem;
            opacity: 0.75;
        }

        .sidebar-heading {
            position: relative;
            display: flex;
            align-items: center;
            height: 42px;
            padding-inline: 20px;
            color: #fff;
            font-size: 0.65rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        .sidebar-heading .sidebar-label { opacity: 0.55; }
        .sidebar-heading-master { color: #ffca28; }
        .sidebar-heading-master .sidebar-label { opacity: 0.85; }
        .sidebar .nav { flex-wrap: nowrap; }
        .sidebar .nav > li { width: 100%; }
        .sidebar-item {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            min-height: 42px;
            padding: 0 16px;
        }
        .sidebar-icon {
            flex: 0 0 24px;
            text-align: center;
            font-size: 1.05rem;
        }
        .sidebar-label { flex-shrink: 0; white-space: nowrap; }
        .sidebar-lock { margin-left: auto; }
        .sidebar-footer .sidebar-item {
            border: 0;
            border-left: 4px solid transparent;
            min-height: 36px;
            text-decoration: none;
        }
        
        .main-content { margin-top: 75px; padding-bottom: 40px; }
        .brand-text-style { color: var(--coffee-gold-light) !important; font-weight: 400; font-size: 1.8rem; letter-spacing: 0.75px; text-decoration: none; }
        .logo-bg-circle { background-color: var(--coffee-gold-light); width: 35px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 50%; margin-right: 12px; }
        
        .user-avatar-nav { width: 49px; height: 49px; display: flex; align-items: center; justify-content: center; }
        .unit-logo-nav { height: 47px; width: 47px; object-fit: cover; border-radius: 6px; background-color: var(--q-surface, white); margin-right: 10px; }
        .btn-privacy-link { font-size: 0.65rem; color: var(--coffee-gold-light); text-decoration: none; opacity: 0.5; }

        .mobile-sidebar-backdrop { display: none; }

        /* Ajustes responsivos compartilhados */
        .table-responsive { overflow-x: auto !important; -webkit-overflow-scrolling: touch; border-radius: 12px; }
        .table-responsive table { width: 100%; }
        .modal-dialog { max-height: calc(100vh - 1rem); }
        .modal-content { max-height: calc(100vh - 1rem); }

        @media (min-width: 768px) {
            .sidebar-collapsed { --sidebar-width: 64px; }
            .sidebar-animating .sidebar { transition: width var(--sidebar-transition); }
            .main-content-with-sidebar {
                width: calc(100% - var(--sidebar-width));
                margin-left: var(--sidebar-width);
            }
            .sidebar-animating .main-content-with-sidebar { transition: width var(--sidebar-transition), margin-left var(--sidebar-transition); }
            .sidebar-label,
            .sidebar-lock { transition: opacity 150ms ease 70ms, transform var(--sidebar-transition); }
            .sidebar-collapsed .sidebar-label,
            .sidebar-collapsed .sidebar-lock {
                opacity: 0;
                transform: translateX(-5px);
                transition-delay: 0ms;
                pointer-events: none;
            }
            .sidebar-heading::after {
                position: absolute;
                left: 20px;
                width: 24px;
                height: 1px;
                background: var(--coffee-gold);
                opacity: 0;
                content: '';
                transition: opacity 150ms ease;
            }
            .sidebar-collapsed .sidebar-heading::after { opacity: 0.3; }
            .sidebar-modules .sidebar-heading::after { left: 50%; transform: translateX(-50%); }
            .sidebar-collapsed .sidebar-modules { margin-inline: 4px; }
            .sidebar-collapsed .sidebar-modules .sidebar-heading .sidebar-label { opacity: 0; }
            .sidebar-collapsed .sidebar-module-chevron,
            .sidebar-collapsed .sidebar-module-empty { display: none; }
            .sidebar-collapsed .sidebar-module-panel .nav { margin-inline-start: 0; padding-inline-start: 0; border: 0; }
            .sidebar-collapsed .sidebar-module-panel .nav-link { padding-inline: 7px; }
        }

        @media (max-width: 767.98px) {
            .navbar-top .container-fluid { height: 55px !important; padding-inline: 8px; }
            .navbar-top { min-height: 55px; }
            .brand-text-style { font-size: 1.15rem; }
            .logo-bg-circle { width: 30px; height: 34px; margin-right: 6px; }
            .logo-bg-circle img { height: 28px; }
            .user-avatar-nav { width: 38px; height: 38px; }

            .sidebar {
                top: 55px;
                bottom: 0;
                width: min(280px, 85vw);
                z-index: 1035;
                box-shadow: 8px 0 24px rgba(0, 0, 0, 0.25);
                overflow-y: auto;
                transform: translateX(-100%);
                visibility: hidden;
                transition: transform 0.2s ease, visibility 0.2s ease;
            }
            .sidebar.mobile-open { transform: translateX(0); visibility: visible; }
            .mobile-sidebar-backdrop.show {
                display: block;
                position: fixed;
                top: 55px;
                right: 0;
                bottom: 0;
                left: 0;
                z-index: 1030;
                border: 0;
                background: rgba(0, 0, 0, 0.4);
            }

            .main-content { margin-top: 55px; padding: 12px 10px 30px !important; }
            .main-content > .container-fluid { padding-left: 0; padding-right: 0; }
            .main-content .card { border-radius: 12px !important; }

            .table-responsive table { min-width: 720px; }
            .table-responsive-inner table { min-width: 720px; }

            .modal-dialog { margin: 0.5rem auto; }
            .modal-dialog.modal-xl,
            .modal-dialog.modal-lg,
            .modal-dialog.modal-sm { max-width: calc(100vw - 1rem); }
            .modal-content { max-height: calc(100vh - 1rem); }
            .modal-body { overflow-y: auto; -webkit-overflow-scrolling: touch; }

            .nav-pills,
            .nav-tabs { flex-wrap: nowrap; overflow-x: auto; }
            .nav-pills .nav-link,
            .nav-tabs .nav-link { white-space: nowrap; }
            .btn-group { flex-wrap: wrap; }
        }

        @media (prefers-reduced-motion: reduce) {
            .sidebar,
            .sidebar-animating .sidebar,
            .sidebar-toggle,
            .sidebar-module.sidebar-item,
            .sidebar-module-chevron,
            .sidebar-module-panel,
            .sidebar-label,
            .sidebar-lock,
            .sidebar-heading::after,
            .sidebar-animating .main-content-with-sidebar { transition: none; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/interface-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/list-tools.css') }}">
</head>
<body>
    <nav class="navbar navbar-dark fixed-top navbar-top shadow-sm py-0">
        <div class="container-fluid d-flex align-items-center justify-content-between" style="height: 55px;">
            
            {{-- Lado esquerdo: botão do menu e nome da empresa --}}
            <div class="d-flex align-items-center" style="flex: 1; min-width: 0;">
                @auth
                <button id="sidebarToggle" class="sidebar-toggle me-2 flex-shrink-0" type="button" aria-controls="appSidebar" aria-label="{{ __('Menu de navegação') }}">
                    <span class="sidebar-toggle-bars" aria-hidden="true"><span></span><span></span><span></span></span>
                </button>
                @endauth

                @if(Auth::check() && Auth::user()->mainCompany && Auth::user()->mainCompany->logo)
                    <img src="{{ asset('storage/' . Auth::user()->mainCompany->logo) }}" class="unit-logo-nav d-none d-md-inline-block">
                @endif
                @if($companyName = Auth::user()?->mainCompany?->name)
                    <span class="text-white fw-bold opacity-75 text-truncate" style="font-size: clamp(0.85rem, 2vw, 1.6rem);">
                        {{ $companyName }}
                    </span>
                @endif
            </div>

            {{-- Centro: Logo Sistema --}}
            <div class="d-flex justify-content-center flex-shrink-0" style="flex: 0 0 auto; margin: 0 5px;">
                <a class="d-flex align-items-center text-decoration-none" href="{{ route('inicio') }}">
                    <div class="logo-bg-circle"><img src="{{ asset('images/logo.png') }}" height="35"></div>
                    <span class="brand-text-style d-none d-sm-inline">Q-Grader</span>
                </a>
            </div>

            {{-- Lado Direito: Usuário --}}
            <div class="d-flex justify-content-end align-items-center" style="flex: 1; min-width: 0;">
                <div class="text-end me-2 d-none d-sm-block text-white">
                    <div class="fw-bold mb-0">{{ Auth::user()->name ?? __('Visitante') }}</div>
                    <small style="color: #cfd8dc !important;">{{ Auth::user()?->hasPermission('dev_access') ? __('Desenvolvedor') : (Auth::user()->profile->name ?? '') }}</small>
                </div>

                @if(Auth::check() && Auth::user()->photo)
                    <div class="rounded-circle shadow-sm border border-2 border-white user-avatar-nav flex-shrink-0" style="overflow: hidden; background-color: var(--q-surface, white);">
                        <img src="{{ asset('storage/' . Auth::user()->photo) }}" alt="User" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                @else
                    <div class="rounded-circle bg-white text-dark shadow-sm user-avatar-nav flex-shrink-0" style="border: 2px solid white;">
                        <i class="bi bi-person-fill fs-4"></i>
                    </div>
                @endif
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            @auth
            <button id="mobileSidebarBackdrop" class="mobile-sidebar-backdrop" type="button" aria-label="{{ __('Fechar menu') }}" tabindex="-1"></button>
            <nav id="appSidebar" class="sidebar" aria-label="{{ __('Menu principal') }}">
                <div class="flex-grow-1">
                    @php
                        $workModule = \App\Support\WorkModule::current(request());
                        $sidebarCompany = Auth::user()->mainCompany;
                        $sidebarModules = array_filter(
                            \App\Support\WorkModule::OPTIONS,
                            fn ($key) => \App\Support\WorkModule::isEnabled($sidebarCompany, $key),
                            ARRAY_FILTER_USE_KEY
                        );
                    @endphp
                    <ul class="nav flex-column mb-2">
                        <li>
                            <a href="{{ route('inicio') }}" class="nav-link sidebar-item {{ request()->routeIs('inicio') ? 'active' : '' }}"
                               title="{{ __('Início') }}" @if(request()->routeIs('inicio')) aria-current="page" @endif>
                                <i class="bi bi-house-door sidebar-icon" aria-hidden="true"></i>
                                <span class="sidebar-label">{{ __('Início') }}</span>
                            </a>
                        </li>
                    </ul>
                    @if($sidebarModules)
                    <section class="sidebar-modules" aria-labelledby="sidebarModulesHeading">
                        <div id="sidebarModulesHeading" class="sidebar-heading">
                            <span class="sidebar-label">{{ __('Módulos') }}</span>
                        </div>
                        <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                            @foreach($sidebarModules as $moduleKey => $moduleOption)
                                @php
                                    $isActiveModule = $workModule === $moduleKey;
                                @endphp
                                <li>
                                    <form method="POST" action="{{ route('modules.select', $moduleKey) }}">
                                        @csrf
                                        <button type="submit" class="sidebar-module sidebar-item"
                                                title="{{ __($moduleOption['label']) }}"
                                                aria-controls="sidebar-module-{{ $moduleKey }}"
                                                aria-expanded="{{ $isActiveModule ? 'true' : 'false' }}"
                                                @if($isActiveModule) aria-current="true" @endif>
                                            <i class="bi {{ $moduleOption['icon'] }} sidebar-icon" aria-hidden="true"></i>
                                            <span class="sidebar-label">{{ __($moduleOption['label']) }}</span>
                                            <i class="bi bi-chevron-down sidebar-module-chevron" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                    <div id="sidebar-module-{{ $moduleKey }}" class="sidebar-module-panel" @unless($isActiveModule) inert @endunless>
                                        <div class="sidebar-module-panel-content">
                                            @if($isActiveModule)
                                                @if($moduleKey === \App\Support\WorkModule::ROASTING)
                                                    @include('layouts.sidebar-roasting')
                                                @elseif($moduleKey === \App\Support\WorkModule::LABORATORY)
                                                    @php
                                                        $canCupping = \App\Support\AnalyticsAccess::allows(Auth::user(), 'laboratory');
                                                        $onCupping = request()->routeIs('laboratorio');
                                                    @endphp
                                                    <ul class="nav flex-column">
                                                        <li>
                                                            <a href="{{ $canCupping ? route('laboratorio') : 'javascript:void(0)' }}"
                                                               class="nav-link sidebar-item {{ $onCupping ? 'active' : '' }}" title="{{ __('Cupping') }}"
                                                               @if($onCupping) aria-current="page" @endif
                                                               @unless($canCupping) onclick="checkAccess(event, true, false)" @endunless>
                                                                <i class="bi bi-cup-hot sidebar-icon" aria-hidden="true"></i>
                                                                <span class="sidebar-label">{{ __('Cupping') }}</span>
                                                                @unless($canCupping)
                                                                    <i class="bi bi-lock-fill sidebar-lock text-secondary" title="{{ __('Sem permissão') }}"></i>
                                                                @endunless
                                                            </a>
                                                        </li>
                                                    </ul>
                                                @elseif($moduleKey === \App\Support\WorkModule::FARMS && (Auth::user()->hasPermission('farm_view') || Auth::user()->hasPermission('farm_full')))
                                                    <ul class="nav flex-column">
                                                        <li>
                                                            <a href="{{ route('modules.show', $moduleKey) }}"
                                                               class="nav-link sidebar-item {{ request()->routeIs('modules.show') ? 'active' : '' }}"
                                                               @if(request()->routeIs('modules.show')) aria-current="page" @endif
                                                               title="{{ __('Selecionar fazenda') }}">
                                                                <i class="bi bi-grid sidebar-icon" aria-hidden="true"></i>
                                                                <span class="sidebar-label">{{ __('Selecionar fazenda') }}</span>
                                                            </a>
                                                        </li>
                                                    </ul>
                                                @else
                                                    <p class="sidebar-module-empty">{{ __('Sem opções disponíveis.') }}</p>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                    @endif

                    <div class="sidebar-heading"><span class="sidebar-label">{{ __('Gestão & Cadastros') }}</span></div>
                    <ul class="nav flex-column">
                        <li>
                            @php
                                $u = auth()->user();
                                $canReg = $u->hasPermission('supplier_view') || $u->hasPermission('supplier_full') || $u->hasPermission('sample_view') || $u->hasPermission('sample_full') || $u->hasPermission('machine_view') || $u->hasPermission('machine_full') || $u->hasPermission('sensory_view') || $u->hasPermission('sensory_full');
                                $canReg = $canReg || (isset($sidebarModules[\App\Support\WorkModule::FARMS]) && ($u->hasPermission('farm_full') || $u->hasPermission('farm_view')));
                            @endphp
                            <a href="{{ $canReg ? route('registries.index') : 'javascript:void(0)' }}" class="nav-link sidebar-item {{ Request::is('registries*') ? 'active' : '' }}" title="{{ __('Cadastros') }}" onclick="if(!{{ $canReg ? 'true' : 'false' }}) alert({{ json_encode(__('Você não tem permissão!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                <i class="bi bi-people sidebar-icon" aria-hidden="true"></i>
                                <span class="sidebar-label">{{ __('Cadastros') }}</span>
                                @if(!$canReg) <i class="bi bi-lock-fill sidebar-lock" title="{{ __('Sem permissão') }}"></i> @endif
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('reports.index') }}" class="nav-link sidebar-item {{ request()->routeIs('reports.*') ? 'active' : '' }}"
                               title="{{ __('Relatórios') }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                                <i class="bi bi-bar-chart-line sidebar-icon" aria-hidden="true"></i>
                                <span class="sidebar-label">{{ __('Relatórios') }}</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('settings') }}" class="nav-link sidebar-item {{ Request::is('settings*') ? 'active' : '' }}" title="{{ __('Configurações') }}">
                                <i class="bi bi-gear sidebar-icon" aria-hidden="true"></i>
                                <span class="sidebar-label">{{ __('Configurações') }}</span>
                            </a>
                        </li>
                    </ul>

                    {{-- PORTAL MASTER - EXCLUSIVO PARA DESENVOLVEDORES --}}
                    @if(auth()->check() && auth()->user()->hasPermission('dev_access'))
                        <div class="sidebar-heading sidebar-heading-master">
                            <span class="sidebar-label"><i class="bi bi-shield-shaded me-1" aria-hidden="true"></i> {{ __('Portal Master') }}</span>
                        </div>
                        <ul class="nav flex-column">
                            <li>
                                <a href="{{ route('master.companies.index') }}" 
                                   class="nav-link sidebar-item {{ Request::is('api/master-panel*') ? 'active' : '' }}" title="{{ __('Gerenciar Empresas') }}"
                                   style="color: #ffca28 !important;">
                                    <i class="bi bi-building-gear sidebar-icon" aria-hidden="true"></i>
                                    <span class="sidebar-label">{{ __('Gerenciar Empresas') }}</span>
                                </a>
                            </li>
                        </ul>
                    @endif
                </div>

                <div class="sidebar-footer mt-auto mb-3">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm sidebar-item w-100 rounded-0" title="{{ __('Sair') }}">
                            <i class="bi bi-box-arrow-right sidebar-icon" aria-hidden="true"></i>
                            <span class="sidebar-label">{{ __('Sair') }}</span>
                        </button>
                    </form>
                    <a href="{{ route('privacy') }}" class="sidebar-item btn-privacy-link" title="{{ __('Privacidade') }}">
                        <i class="bi bi-shield-lock sidebar-icon" aria-hidden="true"></i>
                        <span class="sidebar-label">{{ __('Privacidade') }}</span>
                    </a>
                </div>
            </nav>
            @endauth

            <main class="col-12 px-md-4 main-content {{ Auth::check() ? 'main-content-with-sidebar' : '' }}">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function checkAccess(event, hasModule, hasPermission) {
            if (!hasModule) {
                event.preventDefault();
                alert(@json(__('Este módulo não faz parte do seu plano atual. Entre em contato com o suporte para habilitar.')));
                return false;
            }
            if (!hasPermission) {
                event.preventDefault();
                alert(@json(__('Seu usuário não possui permissão administrativa para acessar este módulo.')));
                return false;
            }
            return true;
        }

        document.addEventListener("DOMContentLoaded", function() {
            const sidebar = document.getElementById('appSidebar');
            if (sidebar) {
                const desktop = window.matchMedia('(min-width: 768px)');
                const root = document.documentElement;
                const backdrop = document.getElementById('mobileSidebarBackdrop');
                const menuToggle = document.getElementById('sidebarToggle');
                const modules = sidebar.querySelector('.sidebar-modules');
                const keepMenuOpen = 'q-grader-reopen-module-menu';
                let mobileOpen = false;

                try {
                    mobileOpen = !desktop.matches && sessionStorage.getItem(keepMenuOpen) === 'true';
                    sessionStorage.removeItem(keepMenuOpen);
                } catch (error) {
                    // A troca de módulo funciona também sem armazenamento local.
                }

                const updateSidebar = function() {
                    const expanded = desktop.matches ? !root.classList.contains('sidebar-collapsed') : mobileOpen;
                    const visible = desktop.matches || mobileOpen;
                    sidebar.classList.toggle('mobile-open', mobileOpen);
                    backdrop.classList.toggle('show', mobileOpen);
                    if (!visible && sidebar.contains(document.activeElement)) {
                        menuToggle.focus();
                    }
                    sidebar.setAttribute('aria-hidden', String(!visible));
                    menuToggle.setAttribute('aria-expanded', String(expanded));
                    const label = expanded
                        ? @json(__('Recolher menu de navegação'))
                        : (desktop.matches ? @json(__('Expandir menu de navegação')) : @json(__('Abrir menu de navegação')));
                    menuToggle.setAttribute('aria-label', label);
                    menuToggle.title = label;
                };

                const closeMobileMenu = function() {
                    if (mobileOpen) {
                        mobileOpen = false;
                        updateSidebar();
                    }
                };

                menuToggle.addEventListener('click', function() {
                    if (desktop.matches) {
                        root.classList.add('sidebar-animating');
                        const collapsed = root.classList.toggle('sidebar-collapsed');
                        try {
                            localStorage.setItem('q-grader-sidebar-collapsed', String(collapsed));
                        } catch (error) {
                            // A preferência vale para a página atual quando o armazenamento está bloqueado.
                        }
                    } else {
                        mobileOpen = !mobileOpen;
                    }
                    updateSidebar();
                });
                backdrop.addEventListener('click', function() {
                    closeMobileMenu();
                    menuToggle.focus();
                });
                document.addEventListener('keydown', function(event) {
                    if (event.key === 'Escape') closeMobileMenu();
                });
                desktop.addEventListener('change', function() {
                    mobileOpen = false;
                    updateSidebar();
                });

                modules.addEventListener('submit', function(event) {
                    const button = event.submitter ?? event.target.querySelector('.sidebar-module');
                    if (!button?.matches('.sidebar-module')) {
                        return;
                    }
                    if (button.hasAttribute('aria-current')) {
                        event.preventDefault();
                        const expanded = button.getAttribute('aria-expanded') === 'false';
                        button.setAttribute('aria-expanded', String(expanded));
                        document.getElementById(button.getAttribute('aria-controls')).toggleAttribute('inert', !expanded);
                    } else if (mobileOpen) {
                        try {
                            sessionStorage.setItem(keepMenuOpen, 'true');
                        } catch (error) {
                            // A próxima página usa o estado padrão do menu.
                        }
                    }
                });

                sidebar.querySelectorAll('a[href]:not([href="javascript:void(0)"])').forEach(function(link) {
                    link.addEventListener('click', closeMobileMenu);
                });
                updateSidebar();
                if (mobileOpen) {
                    modules.querySelector('[aria-current="true"]')?.focus({ preventScroll: true });
                }
            }

            const forms = document.querySelectorAll('form');
            forms.forEach(form => form.setAttribute('autocomplete', 'off'));

            const inputs = document.querySelectorAll('input');
            inputs.forEach(input => input.setAttribute('autocomplete', 'off'));
        });

    </script>
    @auth
        @include('components.list-tools')
        <script src="{{ asset('js/list-tools.js') }}" defer></script>
    @endauth
    @stack('scripts')
</body>
</html>
