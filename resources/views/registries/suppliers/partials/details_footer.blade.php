@php
    $lastEdit = $latestEdits->get($type . ':' . $supplier->id);
@endphp

<div class="modal-footer p-3">
    <div class="me-auto small text-muted">
        <strong>ID #{{ $supplier->id }}</strong>
        @if($lastEdit)
            <span class="d-block">{{ __('Última edição por :name em :date', [
                'name' => $lastEdit->actor_name,
                'date' => \App\Support\OperationalTime::local(\Illuminate\Support\Carbon::parse($lastEdit->created_at))->format(__('d/m/Y H:i')),
            ]) }}</span>
        @endif
    </div>
    <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">{{ __('Fechar') }}</button>
    @if(auth()->user()->hasPermission('supplier_full'))
        <button type="button" class="btn btn-dark rounded-pill" data-bs-toggle="modal" data-bs-target="#modal{{ ucfirst($type) }}"
                data-supplier-edit="{{ route('registries.suppliers.update', [$type, $supplier->id], false) }}"
                data-supplier-id="{{ $supplier->id }}"
                data-supplier-values="{{ json_encode(\Illuminate\Support\Arr::except($supplier->getAttributes(), ['main_company_id', 'is_active', 'created_at', 'updated_at'])) }}">
            {{ __('Editar') }}
        </button>
    @endif
</div>
