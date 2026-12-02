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

    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    @hasSection('workspace-jquery')
        <script defer src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <link rel="stylesheet" href="{{ asset('css/workspace-layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/list-tools.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @stack('page-dependencies')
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
                                    $moduleControl = $isActiveModule ? 'button' : 'a';
                                    $landingRoute = $isActiveModule ? null : \App\Support\WorkModule::landingRoute(Auth::user(), $moduleKey);
                                @endphp
                                <li>
                                    <{{ $moduleControl }} class="sidebar-module sidebar-item"
                                            @if($isActiveModule)
                                                type="button" aria-current="true"
                                            @else
                                                href="{{ $landingRoute ? route($landingRoute, [], false) : route('modules.show', [$moduleKey], false) }}"
                                            @endif
                                            title="{{ __($moduleOption['label']) }}"
                                            aria-controls="sidebar-module-{{ $moduleKey }}"
                                            aria-expanded="{{ $isActiveModule ? 'true' : 'false' }}">
                                        <i class="bi {{ $moduleOption['icon'] }} sidebar-icon" aria-hidden="true"></i>
                                        <span class="sidebar-label">{{ __($moduleOption['label']) }}</span>
                                        <i class="bi bi-chevron-down sidebar-module-chevron" aria-hidden="true"></i>
                                    </{{ $moduleControl }}>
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
                                                        @if($canCupping)
                                                            <li>
                                                                <a href="{{ route('laboratory.q-taster.index') }}" class="nav-link sidebar-item" title="Q-Taster">
                                                                    <i class="bi bi-phone sidebar-icon" aria-hidden="true"></i>
                                                                    <span class="sidebar-label">Q-Taster</span>
                                                                </a>
                                                            </li>
                                                        @endif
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

                const isDirectClick = event => event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;

                modules?.addEventListener('click', function(event) {
                    const control = event.target.closest('.sidebar-module');
                    if (!control) return;

                    if (control.hasAttribute('aria-current')) {
                        const expanded = control.getAttribute('aria-expanded') === 'false';
                        control.setAttribute('aria-expanded', String(expanded));
                        document.getElementById(control.getAttribute('aria-controls')).toggleAttribute('inert', !expanded);
                        return;
                    }

                    if (!isDirectClick(event)) return;
                    control.setAttribute('aria-busy', 'true');
                    if (mobileOpen) {
                        try {
                            sessionStorage.setItem(keepMenuOpen, 'true');
                        } catch (error) {
                            // A próxima página usa o estado padrão do menu.
                        }
                    }
                });

                window.addEventListener('pageshow', function() {
                    modules?.querySelectorAll('[aria-busy="true"]').forEach(control => control.removeAttribute('aria-busy'));
                });
                sidebar.querySelectorAll('a[href]:not(.sidebar-module):not([href="javascript:void(0)"])').forEach(function(link) {
                    link.addEventListener('click', function(event) {
                        if (!isDirectClick(event)) return;
                        if (link.closest('.sidebar-module-panel')) link.setAttribute('aria-busy', 'true');
                        closeMobileMenu();
                    });
                });
                updateSidebar();
                if (mobileOpen) {
                    modules?.querySelector('[aria-current="true"]')?.focus({ preventScroll: true });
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
        <script>
            document.addEventListener('show.bs.modal', ({ target: modal }) => {
                if (modal.closest('.table-responsive')) document.body.append(modal);
            });
        </script>
    @endauth
    @stack('scripts')
</body>
</html>
