<div class="modal" id="stockLotModal" tabindex="-1" aria-labelledby="stockLotModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;"></div>
    </div>
</div>

<template id="stockLotLoading">
    <div class="modal-header border-0 bg-light p-4">
        <h5 id="stockLotModalTitle" class="fw-bold mb-0 text-dark"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
    </div>
    <div class="modal-body p-4" role="status">
        <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>{{ __('Carregando lote…') }}
    </div>
</template>

<script>
    (() => {
        const modal = document.getElementById('stockLotModal');
        const dialog = modal.querySelector('.modal-dialog');
        const content = modal.querySelector('.modal-content');
        const loading = document.getElementById('stockLotLoading');
        let trigger;
        let loadRequest;

        function clearContent() {
            content.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => {
                bootstrap.Tooltip.getInstance(element)?.dispose();
            });
            content.replaceChildren();
        }

        async function loadLot() {
            loadRequest?.abort();
            const request = new AbortController();
            loadRequest = request;

            clearContent();
            content.append(loading.content.cloneNode(true));
            content.querySelector('h5').textContent = trigger.title;

            try {
                const response = await fetch(trigger.dataset.lotUrl, {
                    signal: request.signal,
                    redirect: 'error',
                    headers: { Accept: 'text/html' },
                });
                if (!response.ok) {
                    throw new Error();
                }

                const fragment = await response.text();
                if (request.signal.aborted) {
                    return;
                }

                content.innerHTML = fragment;
                content.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => {
                    bootstrap.Tooltip.getOrCreateInstance(element);
                });
                bootstrap.Modal.getInstance(modal)?.handleUpdate();
            } catch {
                if (!request.signal.aborted) {
                    content.querySelector('.modal-body').textContent = @json(__('Não foi possível carregar o lote. Feche a janela e tente novamente.'));
                }
            }
        }

        modal.addEventListener('show.bs.modal', event => {
            if (!event.relatedTarget?.dataset.lotUrl) {
                event.preventDefault();
                return;
            }

            trigger = event.relatedTarget;
            dialog.classList.toggle('modal-lg', trigger.hasAttribute('data-lot-wide'));
            loadLot();
        });

        modal.addEventListener('hidden.bs.modal', () => {
            loadRequest?.abort();
            clearContent();
        });

        modal.addEventListener('submit', async event => {
            const form = event.target;
            if (!form.matches('[data-lot-submit]')) {
                return;
            }

            event.preventDefault();
            if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
                return;
            }

            const error = content.querySelector('[data-lot-error]');
            const submit = event.submitter ?? form.querySelector('button[type="submit"]');
            if (submit.disabled) {
                return;
            }

            const data = new FormData(form);
            error.hidden = true;
            submit.disabled = true;
            form.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: data,
                    redirect: 'error',
                });

                if (!form.isConnected) {
                    return;
                }

                if (response.status === 422) {
                    const validation = await response.json();
                    error.textContent = Object.values(validation.errors ?? {}).flat().join(' ') || validation.message;
                    error.hidden = false;
                } else if (response.ok) {
                    await loadLot();
                } else {
                    throw new Error();
                }
            } catch {
                error.textContent = @json(__('Não foi possível atualizar os anexos. Tente novamente.'));
                error.hidden = false;
            } finally {
                submit.disabled = false;
                form.removeAttribute('aria-busy');
            }
        });
    })();
</script>
