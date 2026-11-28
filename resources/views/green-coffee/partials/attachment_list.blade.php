<ul class="list-group" aria-label="{{ __('Arquivos do Lote:') }}">
    @forelse($lote->attachments as $file)
        <li class="list-group-item d-flex align-items-center gap-2">
            <div class="small text-break flex-grow-1" style="min-width: 0;">
                <div class="fw-bold">{{ $file->file_name }}</div>
                @if($file->created_at)
                    <time class="text-muted" datetime="{{ $file->created_at->toIso8601String() }}">
                        {{ \App\Support\OperationalTime::local($file->created_at)->format(__('d/m/Y') . ' H:i:s') }}
                    </time>
                @endif
            </div>
            <div class="d-flex flex-shrink-0 gap-1">
                @if($file->previewMimeType())
                    <a href="{{ route('estoque.attachment.show', $file->id) }}" target="_blank" rel="noopener"
                       class="btn btn-sm btn-outline-secondary" title="{{ __('Abrir imagem') }}" aria-label="{{ __('Abrir imagem') }}">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </a>
                @endif
                <a href="{{ route('estoque.attachment.show', ['id' => $file->id, 'download' => 1]) }}"
                   class="btn btn-sm btn-outline-secondary" title="{{ __('Baixar arquivo') }}" aria-label="{{ __('Baixar arquivo') }}">
                    <i class="bi bi-download" aria-hidden="true"></i>
                </a>
                @if($canManage)
                    <form action="{{ route('estoque.attachment.destroy', $file->id) }}" method="POST" data-lot-submit data-confirm="{{ __('Excluir este arquivo?') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Excluir arquivo') }}" aria-label="{{ __('Excluir arquivo') }}">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                        </button>
                    </form>
                @endif
            </div>
        </li>
    @empty
        <li class="list-group-item py-3 text-center text-muted small">{{ __('Sem documentos.') }}</li>
    @endforelse
</ul>
