@if($canOperate)
    <div class="d-flex flex-wrap gap-1 mt-2">
        @if($batch->status === 'pending')
            <button type="button" class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#roastActionModal"
                    data-roast-action="start" data-roast-url="{{ route('roasting.batches.start', $batch->id) }}"
                    data-roast-label="{{ __('Ciclo :number', ['number' => $batch->batch_number]) }}">
                <i class="bi bi-play-fill me-1" aria-hidden="true"></i>{{ __('Iniciar torra') }}
            </button>
        @elseif($batch->status === 'roasting')
            <button type="button" class="btn btn-sm btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#roastActionModal"
                    data-roast-action="finish" data-roast-url="{{ route('roasting.batches.finish', $batch->id) }}"
                    data-roast-label="{{ __('Ciclo :number', ['number' => $batch->batch_number]) }}"
                    data-roast-weight="{{ $batch->weight_in }}"
                    data-roast-start="{{ $batch->started_at ? \App\Support\OperationalTime::local($batch->started_at)->format('Y-m-d\TH:i:s') : '' }}"
                    data-roast-notes="{{ $batch->notes }}" data-roast-special="{{ (int) $batch->is_special_tour }}">
                <i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ __('Finalizar ciclo') }}
            </button>
        @endif

        @unless($primaryOnly ?? false)
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#roastActionModal"
                    data-roast-action="edit" data-roast-url="{{ route('roasting.batches.edit', $batch->id) }}"
                    data-roast-label="{{ __('Ciclo :number', ['number' => $batch->batch_number]) }}"
                    data-roast-notes="{{ $batch->notes }}" data-roast-special="{{ (int) $batch->is_special_tour }}">
                {{ __('Editar ciclo') }}
            </button>
            @if(in_array($batch->status, ['pending', 'roasting'], true))
                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#roastActionModal"
                        data-roast-action="discard" data-roast-url="{{ route('roasting.batches.discard', $batch->id) }}"
                        data-roast-label="{{ __('Ciclo :number', ['number' => $batch->batch_number]) }}">
                    {{ __('Descartar ciclo') }}
                </button>
            @endif
        @endunless
    </div>
@endif
