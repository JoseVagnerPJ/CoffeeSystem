@extends('layouts.app')
@section('workspace-jquery', '1')

@section('title', __('Gestão de Amostras'))

@section('content')
<div class="px-3">
    {{-- Header Reorganizado --}}
    <div class="row align-items-center mb-4 g-3">
        <div class="col-lg-6">
            <h2 class="h4 fw-bold mb-0" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Cadastro de Amostras') }}</h2>
            <p class="text-muted small mb-0">{{ __('Rastreabilidade técnica de cafés.') }}</p>
        </div>

        <div class="col-lg-6 text-lg-end">
            <a href="{{ route('registries.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3 me-2">{{ __('Voltar') }}</a>
            
            {{-- PERMISSÃO: APENAS SAMPLE_FULL PODE CRIAR --}}
            @if(auth()->user()->hasPermission('sample_full'))
                <button type="button" class="btn btn-success shadow-sm d-inline-flex align-items-center px-4 py-2" 
                        data-bs-toggle="modal" data-bs-target="#modalCreateSample">
                    <i class="bi bi-plus-lg me-2"></i> {{ __('Nova Amostra') }}
                </button>
            @else
                <button type="button" class="btn btn-success shadow-sm d-inline-flex align-items-center px-4 py-2 opacity-50" 
                        onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                    <i class="bi bi-lock-fill me-2"></i> {{ __('Nova Amostra') }}
                </button>
            @endif
        </div>
    </div>

    <div class="card border-0 shadow-sm pt-3">
        @include('components.list-toolbar', [
            'tableId' => 'samplesTable',
            'toolbarClass' => 'px-3',
            'searchAction' => route('registries.samples.index'),
            'searchParameters' => $sampleFilters,
            'placeholder' => __('Nome, variedade ou lote...'),
            'filterModal' => 'modalFilterSample',
            'filterCount' => count($sampleFilters),
        ])
        <div class="table-responsive">
            <table id="samplesTable" data-list-table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">{{ __('Lote Interno') }}</th>
                        <th>{{ __('Nome / Apelido') }}</th>
                        <th>{{ __('Origem (Fornecedor)') }}</th>
                        <th>{{ __('Data') }}</th>
                        <th>{{ __('Variedade') }}</th>
                        <th>{{ __('Processo') }}</th>
                        <th>{{ __('Fermentação') }}</th>
                        <th>{{ __('Peneira') }}</th>
                        <th data-list-skip class="text-end pe-4">{{ __('Ações') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($samples as $sample)
                        <tr>
                            <td class="ps-4 fw-bold text-muted">#{{ $sample->id }}</td>
                            <td>
                                <span class="fw-bold text-dark">{{ $sample->name }}</span>
                                <div class="small text-muted">{{ __('Lote Forn:') }} {{ $sample->supplier_batch }}</div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">{{ $sample->origin->name ?? __('N/D') }}</div>
                                <small class="text-muted text-uppercase" style="font-size: 0.7rem;">
                                    {{ $sample->origin_type == 'App\Models\Farm' ? __('Fazenda') : ($sample->origin_type == 'App\Models\Producer' ? __('Produtor') : __('Empresa')) }}
                                </small>
                            </td>
                            <td data-sort-value="{{ $sample->receipt_date }}">{{ $sample->receipt_date ? \Carbon\Carbon::parse($sample->receipt_date)->format(__('d/m/Y')) : '—' }}</td>
                            <td>{{ $sample->variety }}</td>
                            <td>
                                <span class="badge rounded-pill border text-dark fw-normal" style="background-color: var(--bs-body-bg, var(--coffee-cream));">
                                    {{ __($sample->drying_process) }}
                                </span>
                            </td>
                            <td>{{ $sample->fermentation ?? '-' }}</td>
                            <td>{{ $sample->screen ?? '-' }}</td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    {{-- PERMISSÃO: FULL OU VIEW PODEM VER DETALHES --}}
                                    @if(auth()->user()->hasPermission('sample_full') || auth()->user()->hasPermission('sample_view'))
                                        <button type="button" class="btn btn-sm btn-outline-primary border-0 btn-view-sample" 
                                                data-sample-id="{{ $sample->id }}"><i class="bi bi-eye-fill fs-5"></i></button>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary border-0 opacity-50" 
                                                onclick="alert({{ json_encode(__('Você não tem permissão para acessar esse módulo!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                            <i class="bi bi-lock-fill fs-5"></i>
                                        </button>
                                    @endif
                                    
                                    {{-- PERMISSÃO: APENAS SAMPLE_FULL PODE EXCLUIR --}}
                                    @if(auth()->user()->hasPermission('sample_full'))
                                        <form action="{{ route('registries.samples.destroy', $sample->id) }}" method="POST" class="d-inline" onsubmit="return confirm({{ json_encode(__('Excluir?'), JSON_HEX_APOS | JSON_HEX_QUOT) }});">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger border-0"><i class="bi bi-trash-fill fs-5"></i></button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-secondary border-0 opacity-50" 
                                                onclick="alert({{ json_encode(__('Você não tem permissão para excluir amostras!'), JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                            <i class="bi bi-lock-fill fs-5"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-5 text-muted">{{ __('Nenhuma amostra encontrada.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modais --}}
<div class="modal fade" id="modalViewSample" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" id="modalViewSampleContent" style="border-radius: 16px;"></div>
    </div>
</div>

@include('registries.samples.partials.create')
@include('registries.samples.partials.filter')

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        $(document).on('click', '.btn-view-sample', function() {
            var sampleId = $(this).data('sample-id');
            var modalContent = $('#modalViewSampleContent');
            
            modalContent.html('<div class="modal-body text-center py-5"><div class="spinner-border text-primary"></div></div>');
            new bootstrap.Modal('#modalViewSample').show();
            
            $.get('/registries/samples/' + sampleId + '/info', function(data) { 
                modalContent.html(data); 
            }).fail(function() {
                modalContent.html('<div class="modal-body text-center py-4 text-danger">{{ __('Erro ao carregar informações.') }}</div>');
            });
        });
    });
</script>
@endpush
@endsection
