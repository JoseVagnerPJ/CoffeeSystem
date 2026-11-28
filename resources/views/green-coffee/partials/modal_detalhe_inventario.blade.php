<div class="modal" id="modalHistoricoDetalhe" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="print-sheet modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header bg-light border-0 py-3 no-print">
                <h5 class="fw-bold mb-0">{{ __('Detalhes do Inventário #') }}<span id="det-id">--</span></h5>
                <div class="ms-auto d-flex gap-2">
                    {{-- BOTÃO IMPRIMIR --}}
                    <button type="button" id="det-print" class="btn btn-sm btn-dark rounded-pill px-3 no-print" onclick="window.print()" disabled>
                        <i class="bi bi-printer me-1"></i> {{ __('Imprimir') }}
                    </button>
                    <button type="button" class="btn-close no-print" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <div class="d-none d-print-block">
                    @include('reports.print-header', ['reportTitle' => __('Inventário')])
                    <p class="fw-bold">{{ __('Detalhes do Inventário #') }}<span id="det-print-id"></span></p>
                </div>
                <div class="row mb-4">
                    <div class="col-6">
                        <label class="text-muted small text-uppercase fw-bold d-block">{{ __('Responsável') }}</label>
                        <span id="det-user" class="fw-bold text-dark">--</span>
                    </div>
                    <div class="col-6 text-end">
                        <label class="text-muted small text-uppercase fw-bold d-block">{{ __('Data de Realização') }}</label>
                        <span id="det-data" class="fw-bold text-dark">--</span>
                    </div>
                </div>
                <div id="det-status" class="py-2 text-muted no-print" role="status" hidden></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr class="small text-muted text-uppercase">
                                <th>{{ __('LOTE') }}</th>
                                <th class="text-center">{{ __('SISTEMA') }}</th>
                                <th class="text-center">{{ __('APURADO') }}</th>
                                <th class="text-center">{{ __('DIFERENÇA') }}</th>
                                <th>{{ __('OBSERVAÇÕES') }}</th>
                            </tr>
                        </thead>
                        <tbody id="det-body">
                            {{-- Preenchido via JavaScript --}}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    #modalHistoricoDetalhe.show {
        position: static !important;
        overflow: visible !important;
    }
    #modalHistoricoDetalhe .modal-dialog {
        display: block;
        margin: 0;
        width: 100%;
        max-width: none;
    }
    #modalHistoricoDetalhe .modal-body { padding: 0 !important; }
    #modalHistoricoDetalhe .modal-body,
    #modalHistoricoDetalhe .modal-content,
    #modalHistoricoDetalhe .table-responsive {
        overflow: visible !important;
        scrollbar-width: none;
    }
    #modalHistoricoDetalhe ::-webkit-scrollbar { display: none; }
}
</style>

<script>
window.viewInventoryDetail = function(id) {
    const modal = document.getElementById('modalHistoricoDetalhe');
    const status = document.getElementById('det-status');
    const print = document.getElementById('det-print');
    $('#det-id, #det-print-id').text(id);
    $('#det-user, #det-data').text('--');
    $('#det-body').empty();
    status.textContent = @json(__('CARREGANDO...'));
    status.hidden = false;
    print.disabled = true;
    bootstrap.Modal.getOrCreateInstance(modal).show();

    const request = $.ajax({
        url: `/green-coffee/inventory/history/${id}`,
        method: 'GET',
        success: function(data) {
            $('#det-id').text(data.session.id);
            $('#det-print-id').text(data.session.id);
            $('#det-user').text(data.session.user ? data.session.user.name : @json(__('Sistema')));
            
            $('#det-data').text(data.inventory_date_label || '--');
            
            const rows = document.createDocumentFragment();
            data.adjustments.forEach(adj => {
                const systemWeight = parseFloat(adj.system_weight) || 0;
                const physicalWeight = parseFloat(adj.physical_weight) || 0;
                const difference = physicalWeight - systemWeight;

                // Lógica de cores baseada na diferença calculada
                const diffCol = difference < 0 ? 'text-danger' : (difference > 0 ? 'text-primary' : 'text-success');
                const diffSignal = difference > 0 ? '+' : '';

                const row = $('<tr>').append(
                    $('<td class="small fw-bold text-uppercase">').text(adj.reference),
                    $('<td class="text-center small">').text(`${systemWeight.toFixed(1)}kg`),
                    $('<td class="text-center small">').text(`${physicalWeight.toFixed(1)}kg`),
                    $('<td class="text-center small fw-bold">').addClass(diffCol).text(`${diffSignal}${difference.toFixed(1)}kg`),
                    $('<td class="small text-muted italic">').text(adj.reason || '-')
                );
                rows.append(row[0]);
            });
            
            $('#det-body').append(rows);
            status.hidden = true;
            print.disabled = false;
        },
        error: function(xhr, result) {
            if (result !== 'abort') {
                status.textContent = @json(__('Erro ao carregar detalhes do inventário.'));
            }
        }
    });
    modal.addEventListener('hidden.bs.modal', () => request.abort(), { once: true });
};
</script>
