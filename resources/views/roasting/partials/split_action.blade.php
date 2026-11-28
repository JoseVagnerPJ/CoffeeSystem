@php
    $pendingCount = $demand->batches->where('status', 'pending')->count();
    $minimumToKeep = (int) ($demand->batches->count() === $pendingCount);
@endphp
@if($canOperate && $pendingCount > $minimumToKeep)
    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-bs-toggle="modal" data-bs-target="#roastActionModal"
            data-roast-action="split" data-roast-url="{{ route('roasting.demands.split', $demand->id) }}"
            data-roast-label="{{ $demand->lot?->reference }}" data-roast-min="{{ $minimumToKeep }}" data-roast-max="{{ $pendingCount - 1 }}">
        <i class="bi bi-diagram-2 me-1" aria-hidden="true"></i>{{ __('Dividir demanda') }}
    </button>
@endif
