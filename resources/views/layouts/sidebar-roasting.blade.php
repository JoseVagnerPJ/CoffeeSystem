<ul class="nav flex-column">
    <li>
        <a class="nav-link sidebar-item {{ Request::is('/') ? 'active' : '' }}" href="{{ route('inicio') }}" title="{{ __('Início') }}">
            <i class="bi bi-house-door sidebar-icon" aria-hidden="true"></i>
            <span class="sidebar-label">{{ __('Início') }}</span>
        </a>
    </li>

    <li>
        @php
            $hasModule = auth()->user()->mainCompany->mod_stock ?? false;
            $hasPerm = auth()->user()->hasPermission('green_coffee_view') || auth()->user()->hasPermission('green_coffee_full');
        @endphp
        <a href="{{ ($hasModule && $hasPerm) ? route('estoque.index') : 'javascript:void(0)' }}"
           class="nav-link sidebar-item {{ Request::is('green-coffee*') ? 'active' : '' }}" title="{{ __('Estoque Verde') }}"
           onclick="checkAccess(event, {{ $hasModule ? 'true' : 'false' }}, {{ $hasPerm ? 'true' : 'false' }})">
            <i class="bi bi-box-seam sidebar-icon" aria-hidden="true"></i>
            <span class="sidebar-label">{{ __('Estoque Verde') }}</span>
            @if(!$hasModule)
                <i class="bi bi-lock-fill sidebar-lock text-danger" title="{{ __('Módulo não contratado') }}"></i>
            @elseif(!$hasPerm)
                <i class="bi bi-lock-fill sidebar-lock text-secondary" title="{{ __('Sem permissão') }}"></i>
            @endif
        </a>
    </li>

    <li>
        @php
            $hasModule = auth()->user()->mainCompany->mod_lab ?? false;
            $hasPerm = auth()->user()->hasPermission('lab_view') || auth()->user()->hasPermission('lab_full');
        @endphp
        <a href="{{ ($hasModule && $hasPerm) ? route('laboratorio') : 'javascript:void(0)' }}"
           class="nav-link sidebar-item {{ Request::is('laboratory*') ? 'active' : '' }}" title="{{ __('Laboratório') }}"
           onclick="checkAccess(event, {{ $hasModule ? 'true' : 'false' }}, {{ $hasPerm ? 'true' : 'false' }})">
            <i class="bi bi-clipboard-pulse sidebar-icon" aria-hidden="true"></i>
            <span class="sidebar-label">{{ __('Laboratório') }}</span>
            @if(!$hasModule)
                <i class="bi bi-lock-fill sidebar-lock text-danger" title="{{ __('Módulo não contratado') }}"></i>
            @elseif(!$hasPerm)
                <i class="bi bi-lock-fill sidebar-lock text-secondary" title="{{ __('Sem permissão') }}"></i>
            @endif
        </a>
    </li>

    <li>
        @php
            $hasModule = auth()->user()->mainCompany->mod_roast ?? false;
            $hasPerm = auth()->user()->hasPermission('roast_view') || auth()->user()->hasPermission('roast_full');
        @endphp
        <a href="{{ ($hasModule && $hasPerm) ? route('roasting.index') : 'javascript:void(0)' }}"
           class="nav-link sidebar-item {{ Request::is('roasting*') ? 'active' : '' }}" title="{{ __('Torrefação') }}"
           onclick="checkAccess(event, {{ $hasModule ? 'true' : 'false' }}, {{ $hasPerm ? 'true' : 'false' }})">
            <i class="bi bi-fire sidebar-icon" aria-hidden="true"></i>
            <span class="sidebar-label">{{ __('Torrefação') }}</span>
            @if(!$hasModule)
                <i class="bi bi-lock-fill sidebar-lock text-danger" title="{{ __('Módulo não contratado') }}"></i>
            @elseif(!$hasPerm)
                <i class="bi bi-lock-fill sidebar-lock text-secondary" title="{{ __('Sem permissão') }}"></i>
            @endif
        </a>
    </li>

</ul>
