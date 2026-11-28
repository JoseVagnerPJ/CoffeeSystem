<div class="modal" id="roastActionModal" tabindex="-1" aria-labelledby="roastActionTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content shadow" id="roastActionForm" method="POST">
            @csrf
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5 fw-bold" id="roastActionTitle"></h2>
                    <small class="text-muted" id="roastActionLabel"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Fechar') }}"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger" id="roastActionError" role="alert" hidden></div>
                <fieldset data-roast-fields="start" hidden disabled>
                    <p class="mb-0">{{ __('O cronômetro começa ao confirmar o início do ciclo.') }}</p>
                </fieldset>
                <fieldset data-roast-fields="finish" hidden disabled>
                    <label for="roastWeightOut" class="form-label">{{ __('Peso final (kg)') }}</label>
                    <input type="number" name="weight_out" id="roastWeightOut" class="form-control mb-3" min="0.01" step="0.01" required>
                    <label for="roastStartTime" class="form-label">{{ __('Horário de início') }}</label>
                    <input type="datetime-local" name="start_time" id="roastStartTime" class="form-control mb-3" step="1" required>
                </fieldset>
                <fieldset data-roast-fields="finish edit" hidden disabled>
                    <input type="hidden" name="is_special" value="0">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_special" id="roastIsSpecial" value="1">
                        <label class="form-check-label" for="roastIsSpecial">{{ __('Rota Especial') }}</label>
                    </div>
                </fieldset>
                <fieldset data-roast-fields="finish edit clean" hidden disabled>
                    <label class="form-label" for="roastActionNotes">{{ __('Observações') }}</label>
                    <textarea class="form-control" id="roastActionNotes" name="notes" rows="3" maxlength="4000"></textarea>
                    <p class="form-text mb-0" id="roastCleaningHelp" hidden>{{ __('A limpeza ficará no histórico e zerará o contador do torrador.') }}</p>
                </fieldset>
                <fieldset data-roast-fields="discard" hidden disabled>
                    <p>{{ __('O ciclo será marcado como descartado. O peso reservado permanece baixado do lote.') }}</p>
                    <label class="form-label" for="roastDiscardReason">{{ __('Motivo do descarte') }}</label>
                    <textarea class="form-control" name="justification" id="roastDiscardReason" rows="3" maxlength="4000"></textarea>
                </fieldset>
                <fieldset data-roast-fields="split" hidden disabled>
                    <label class="form-label" for="roastRemaining">{{ __('Ciclos pendentes a manter nesta demanda') }}</label>
                    <input type="number" class="form-control" name="num_remaining" id="roastRemaining" step="1" required>
                    <p class="form-text mb-0">{{ __('Os demais ciclos pendentes irão para uma nova demanda na fila.') }}</p>
                </fieldset>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                <button type="submit" class="btn btn-success fw-bold" id="roastActionSubmit">{{ __('Confirmar') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
    (() => {
        const modal = document.getElementById('roastActionModal');
        const form = document.getElementById('roastActionForm');
        const error = document.getElementById('roastActionError');
        const submit = document.getElementById('roastActionSubmit');
        const titles = {
            start: @json(__('Iniciar torra')),
            finish: @json(__('Finalizar ciclo')),
            edit: @json(__('Editar ciclo')),
            discard: @json(__('Descartar ciclo')),
            split: @json(__('Dividir demanda')),
            clean: @json(__('Registrar limpeza')),
        };

        modal.addEventListener('show.bs.modal', event => {
            const data = event.relatedTarget.dataset;
            const action = data.roastAction;
            form.reset();
            form.action = data.roastUrl;
            error.hidden = true;
            document.getElementById('roastActionTitle').textContent = titles[action];
            document.getElementById('roastActionLabel').textContent = data.roastLabel ?? '';
            document.getElementById('roastCleaningHelp').hidden = action !== 'clean';
            form.querySelectorAll('[data-roast-fields]').forEach(fieldset => {
                fieldset.disabled = fieldset.hidden = !fieldset.dataset.roastFields.split(' ').includes(action);
            });
            document.getElementById('roastActionNotes').value = data.roastNotes ?? '';
            document.getElementById('roastIsSpecial').checked = data.roastSpecial === '1';
            document.getElementById('roastWeightOut').max = data.roastWeight ?? '';
            document.getElementById('roastStartTime').value = data.roastStart ?? '';
            const remaining = document.getElementById('roastRemaining');
            remaining.min = data.roastMin ?? '';
            remaining.max = data.roastMax ?? '';
            remaining.value = data.roastMax ?? '';
            submit.textContent = titles[action];
            submit.classList.toggle('btn-danger', action === 'discard');
            submit.classList.toggle('btn-success', action !== 'discard');
        });

        modal.addEventListener('hide.bs.modal', event => {
            if (submit.disabled) event.preventDefault();
        });

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (submit.disabled) return;
            submit.disabled = true;
            error.hidden = true;
            try {
                const response = await fetch(form.action, {
                    method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form),
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    const message = Object.values(result.errors ?? {}).flat().join(' ') || result.message;
                    throw new Error(message);
                }
                window.location.reload();
            } catch (failure) {
                error.textContent = failure instanceof SyntaxError || !failure.message
                    ? @json(__('Não foi possível concluir a operação. Tente novamente.'))
                    : failure.message;
                error.hidden = false;
                submit.disabled = false;
            }
        });
    })();
</script>
