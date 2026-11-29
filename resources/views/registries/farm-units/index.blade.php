@extends('layouts.app')

@section('title', __('Fazendas e Talhões'))

@section('content')
<div class="container-fluid py-3">
    <header class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">{{ __('Fazendas e Talhões') }}</h1>
            <p class="text-muted mb-0">{{ __('A área de café de cada fazenda é a soma das áreas produtivas dos seus talhões.') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('registries.index') }}">{{ __('Voltar') }}</a>
            @if($canCreate && ($tab === 'farms' || $farms->isNotEmpty()))
                <button class="btn btn-sm btn-dark" type="button" data-bs-toggle="modal"
                        data-bs-target="{{ $tab === 'farms' ? '#createFarmUnit' : '#createFarmPlot' }}">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ $tab === 'farms' ? __('Nova Fazenda') : __('Novo Talhão') }}
                </button>
            @endif
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <nav class="nav nav-pills gap-1 mb-3" aria-label="{{ __('Fazendas e Talhões') }}">
        @foreach(['farms' => __('Fazendas'), 'plots' => __('Talhões')] as $key => $label)
            <a class="nav-link rounded-pill {{ $tab === $key ? 'active' : '' }}"
               href="{{ route('registries.farm-units.index', ['tab' => $key]) }}"
               @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if($tab === 'farms')
    <section class="card p-3 shadow-sm">
        @include('components.list-toolbar', ['tableId' => 'farmUnitsTable', 'placeholder' => __('Buscar fazenda...')])
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="farmUnitsTable" data-list-table>
                <thead class="table-light">
                    <tr>
                        <th scope="col">{{ __('Nome da Fazenda') }}</th>
                        <th scope="col">{{ __('Localização') }}</th>
                        <th scope="col">{{ __('Área total (ha)') }}</th>
                        <th scope="col">{{ __('Área de café (ha)') }}</th>
                        <th scope="col">{{ __('Benefício no local') }}</th>
                        <th scope="col" class="text-end" data-list-skip>{{ __('Ações') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($farms as $farm)
                        <tr>
                            <td class="fw-semibold">{{ $farm->name }}</td>
                            <td>{{ collect([$farm->city, $farm->state, $farm->country])->filter()->implode(' · ') ?: '—' }}</td>
                            <td data-sort-value="{{ $farm->total_area_ha }}">{{ $farm->total_area_ha === null ? '—' : \App\Support\LocalizedNumber::format($farm->total_area_ha, 2) }}</td>
                            <td data-sort-value="{{ $farm->productive_area_ha ?? 0 }}">{{ \App\Support\LocalizedNumber::format($farm->productive_area_ha ?? 0, 2) }}</td>
                            <td>{{ $farm->has_processing === null ? '—' : ($farm->has_processing ? __('Sim') : __('Não')) }}</td>
                            <td>
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal"
                                            data-bs-target="#viewFarmUnit{{ $farm->id }}" title="{{ __('Informações') }}" aria-label="{{ __('Informações') }}">
                                        <i class="bi bi-info-circle-fill text-info" aria-hidden="true"></i>
                                    </button>
                                    @if($canCreate)
                                        @include('registries.farm-units.delete', [
                                            'deleteRoute' => route('registries.farm-units.destroy', $farm->id),
                                            'warning' => __('Excluir a fazenda :name? Todos os talhões associados também serão excluídos. Esta ação é permanente.', ['name' => $farm->name]),
                                        ])
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">{{ __('Nenhuma fazenda cadastrada.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @else
        @include('registries.farm-units.plots')
    @endif
</div>

@if($tab === 'farms')
    @if($canCreate)
        @include('registries.farm-units.create')
    @endif
    @foreach($farms as $farm)
        @include('registries.farm-units.details')
        @if($canCreate)
            @include('registries.farm-units.create', ['editingFarm' => $farm])
        @endif
    @endforeach
@else
    @if($canCreate && $farms->isNotEmpty())
        @include('registries.farm-units.create-plot')
    @endif
    @foreach($plots as $plot)
        @include('registries.farm-units.plot-details')
        @if($canCreate)
            @include('registries.farm-units.create-plot', ['editingPlot' => $plot])
        @endif
    @endforeach
@endif
@endsection

@if($canCreate)
    @push('scripts')
        <script>
            document.querySelectorAll('[data-edit-modal]').forEach((button) => {
                button.addEventListener('click', () => {
                    const details = button.closest('.modal');
                    const editForm = document.getElementById(button.dataset.editModal);

                    details.addEventListener('hidden.bs.modal', () => {
                        bootstrap.Modal.getOrCreateInstance(editForm).show();
                    }, { once: true });
                    bootstrap.Modal.getInstance(details).hide();
                });
            });
        </script>
    @endpush
@endif
