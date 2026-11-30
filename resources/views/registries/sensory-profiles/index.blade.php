@extends('layouts.app')
@section('workspace-jquery', '1')

@section('title', __('Perfis Sensoriais'))

@section('content')
<div class="px-3">
    {{-- Header Padronizado --}}
    <div class="row align-items-center mb-4 g-3">
        <div class="col-lg-6">
            <h2 class="h4 fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Perfis Sensoriais') }}</h2>
            <p class="text-muted small mb-0">{{ __('Gestão de identidades sensoriais e Blends.') }}</p>
        </div>

        <div class="col-lg-6 text-lg-end">
            {{-- PERMISSÃO: APENAS SENSORY_FULL PODE CRIAR --}}
            @if(auth()->user()->hasPermission('sensory_full'))
                <button type="button" class="btn btn-dark shadow-sm d-inline-flex align-items-center px-4 py-2" 
                        data-bs-toggle="modal" data-bs-target="#modalCreateProfile">
                    <i class="bi bi-plus-lg me-2"></i> {{ __('Novo Perfil') }}
                </button>
            @else
                <button type="button" class="btn btn-dark shadow-sm d-inline-flex align-items-center px-4 py-2 opacity-50" 
                        onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                    <i class="bi bi-lock-fill me-2"></i> {{ __('Novo Perfil') }}
                </button>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm pt-3">
        @include('components.list-toolbar', [
            'tableId' => 'sensoryProfilesTable',
            'toolbarClass' => 'px-3',
            'searchAction' => route('registries.sensory-profiles.index'),
            'searchParameters' => $sensoryFilters,
            'placeholder' => __('Nome ou notas...'),
            'filterModal' => 'modalFilterSensory',
            'filterCount' => count($sensoryFilters),
        ])
        <div class="table-responsive">
            <table id="sensoryProfilesTable" data-list-table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">{{ __('Cor') }}</th>
                        <th>{{ __('Nome do Perfil') }}</th>
                        <th>{{ __('Tipo') }}</th>
                        <th>{{ __('Torra') }}</th>
                        <th>{{ __('Notas') }}</th>
                        <th data-list-skip class="text-end pe-4">{{ __('Ações') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($profiles as $profile)
                        <tr>
                            <td class="ps-4" data-list-text="{{ $profile->color_hex }}">
                                <div style="width: 25px; height: 25px; border-radius: 6px; background-color: {{ $profile->color_hex }}; border: 1px solid var(--q-border, #ddd);"></div>
                            </td>
                            <td class="fw-bold text-dark">{{ $profile->name }}</td>
                            <td>
                                <span class="badge {{ $profile->is_blend ? 'bg-primary' : 'bg-secondary' }} rounded-pill" style="font-size: 0.7rem;">
                                    {{ $profile->is_blend ? 'BLEND' : 'ÚNICO' }}
                                </span>
                            </td>
                            <td>{{ __($profile->roast_intensity) }}</td>
                            <td class="text-muted small">{{ $profile->notes }}</td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    {{-- PERMISSÃO: FULL OU VIEW PODEM VER DETALHES --}}
                                    @if(auth()->user()->hasPermission('sensory_full') || auth()->user()->hasPermission('sensory_view'))
                                        <button type="button" class="btn btn-sm btn-outline-primary border-0 btn-view-profile" 
                                                data-id="{{ $profile->id }}" title="{{ __('Ver Ficha') }}">
                                            <i class="bi bi-eye-fill fs-5"></i>
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary border-0 opacity-50" 
                                                onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                            <i class="bi bi-lock-fill fs-5"></i>
                                        </button>
                                    @endif

                                    {{-- PERMISSÃO: APENAS SENSORY_FULL PODE EXCLUIR --}}
                                    @if(auth()->user()->hasPermission('sensory_full'))
                                        <form action="{{ route('registries.sensory-profiles.destroy', $profile->id) }}" method="POST" onsubmit="return confirm({{ json_encode(__('Excluir perfil?'), JSON_HEX_APOS | JSON_HEX_QUOT) }});">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger border-0" title="{{ __('Excluir') }}">
                                                <i class="bi bi-trash-fill fs-5"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary border-0 opacity-50" 
                                                onclick="alert({{ json_encode(__('Você não tem permissão para excluir perfis sensoriais!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                            <i class="bi bi-lock-fill fs-5"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr style="pointer-events: none; background: transparent !important;">
                            <td colspan="6" class="text-center py-5 text-muted">
                                {{ __('Nenhum perfil encontrado.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modais --}}
<div class="modal fade" id="modalViewProfile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" id="modalViewProfileContent" style="border-radius: 16px;"></div>
    </div>
</div>

{{-- Includes com caminhos atualizados --}}
@include('registries.sensory-profiles.partials.create')
@include('registries.sensory-profiles.partials.filter')

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        $(document).on('click', '.btn-view-profile', function() {
            var profileId = $(this).data('id');
            var modalContent = $('#modalViewProfileContent');
            modalContent.html('<div class="p-5 text-center"><div class="spinner-border text-primary"></div></div>');
            new bootstrap.Modal('#modalViewProfile').show();
            
            $.get('/registries/sensory-profiles/' + profileId, function(data) {
                modalContent.html(data);
            });
        });
    });
</script>
@endpush
@endsection
