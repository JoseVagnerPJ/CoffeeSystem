@foreach($links as $linkedSupplier)
    <div class="small text-muted mt-1">
        <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>{{ isset($label) ? __($label, ['name' => $linkedSupplier->name]) : $linkedSupplier->name }}
        @if(isset($via) && $linkedSupplier->{$via}->isNotEmpty())
            <span class="d-block ms-3">
                <i class="bi bi-diagram-2 me-1" aria-hidden="true"></i>
                {{ __($viaLabel, ['names' => $linkedSupplier->{$via}->pluck('name')->implode(', ')]) }}
            </span>
        @endif
    </div>
@endforeach
