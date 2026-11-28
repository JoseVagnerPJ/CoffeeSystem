@php($canManage = auth()->user()->hasPermission('green_coffee_full'))

<div class="modal-header border-0 bg-light p-4">
    <div>
        <h5 id="stockLotModalTitle" class="fw-bold mb-0 text-dark"><i class="bi bi-paperclip me-2 text-info"></i>{{ __('Gerenciar Anexos') }}</h5>
        <small class="text-muted">{{ __('Referência:') }} {{ $lote->reference }}</small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
</div>

<div class="modal-body p-4">
    <div class="alert alert-danger" role="alert" data-lot-error hidden></div>
    @include('green-coffee.partials.attachment_list')

    @if($canManage)
        <form action="{{ route('estoque.attach', $lote->id) }}" method="POST" enctype="multipart/form-data" data-lot-submit class="mt-4">
            @csrf
            <div class="p-3 rounded-3 border">
                <label for="lotAttachmentFiles" class="fw-bold mb-2">{{ __('Adicionar arquivos') }}</label>
                <input type="file" id="lotAttachmentFiles" name="files[]" class="form-control" aria-describedby="lotAttachmentLimits" multiple required>
                <div class="form-text" id="lotAttachmentLimits">{{ __('Até 10 arquivos por envio, com até 2 MB cada.') }}</div>
                <button type="submit" class="btn btn-info w-100 rounded-pill fw-bold mt-3">{{ __('Enviar arquivos') }}</button>
            </div>
        </form>
    @endif
</div>
