@php
    $user = Auth::user();
    $submodules = array_filter(
        \App\Support\WorkModule::ROASTING_SUBMODULES,
        fn ($key) => \App\Support\WorkModule::isEnabled($user->mainCompany, $key),
        ARRAY_FILTER_USE_KEY
    );
@endphp

@if($submodules)
    <ul class="nav flex-column">
        @foreach($submodules as $submodule)
            @php
                $permission = $submodule['permission'];
                $hasPermission = $user->hasPermission($permission . '_view') || $user->hasPermission($permission . '_full');
                $active = request()->is($submodule['path']);
            @endphp
            <li>
                <a href="{{ $hasPermission ? route($submodule['route']) : 'javascript:void(0)' }}"
                   class="nav-link sidebar-item {{ $active ? 'active' : '' }}" title="{{ __($submodule['label']) }}"
                   @if($active) aria-current="page" @endif
                   @unless($hasPermission) onclick="checkAccess(event, true, false)" @endunless>
                    <i class="bi {{ $submodule['icon'] }} sidebar-icon" aria-hidden="true"></i>
                    <span class="sidebar-label">{{ __($submodule['label']) }}</span>
                    @unless($hasPermission)
                        <i class="bi bi-lock-fill sidebar-lock text-secondary" title="{{ __('Sem permissão') }}"></i>
                    @endunless
                </a>
            </li>
        @endforeach
    </ul>
@else
    <p class="sidebar-module-empty">{{ __('Sem opções disponíveis.') }}</p>
@endif
