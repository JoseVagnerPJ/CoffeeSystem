<div class="modal fade" id="modalCreateRoast" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-fire me-2 text-warning"></i>{{ __('Nova Demanda de Torra') }}</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form action="{{ route('roasting.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    @if($errors->roastDemand->any())
                        <div class="alert alert-danger" role="alert">{{ $errors->roastDemand->first() }}</div>
                    @endif
                    <div class="row g-3">
                        {{-- Coluna Inputs --}}
                        <div class="col-lg-8">
                            <div class="row g-3">
                                {{-- Busca Lote --}}
                                <div class="col-md-9 position-relative">
                                    <label class="form-label small fw-bold text-muted">{{ __('LOTE DE CAFÉ VERDE') }}</label>
                                    <input type="text" id="ajax-lot-search" class="form-control" placeholder="{{ __('Digite para buscar lote...') }}" autocomplete="off">
                                    <input type="hidden" name="green_coffee_lot_id" id="lot_id_val">
                                    <div id="lot-res" class="list-group position-absolute w-100 shadow-lg d-none" style="z-index:1000"></div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <label class="form-label small fw-bold text-muted">{{ __('ESTOQUE') }}</label>
                                    <div class="p-2 border rounded bg-light position-relative">
                                        <span id="display-stock" class="fw-bold">0.0</span> kg
                                        <small id="display-delta" class="text-danger d-block fw-bold d-none" style="font-size:0.6rem">-0.00</small>
                                    </div>
                                </div>

                                {{-- Perfil e Cor --}}
                                <div class="col-md-6 position-relative">
                                    <label class="form-label small fw-bold text-muted">{{ __('PERFIL SENSORIAL') }}</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><div id="color-indicator" style="width:18px; height:18px; border-radius:4px; background:var(--q-muted-surface, #eee); border: 1px solid var(--q-border, #ddd);"></div></span>
                                        <input type="text" id="ajax-profile-search" class="form-control" placeholder="{{ __('Buscar perfil...') }}" autocomplete="off">
                                    </div>
                                    <input type="hidden" name="sensory_profile_id" id="profile_id_val">
                                    <div id="profile-res" class="list-group position-absolute w-100 shadow d-none" style="z-index:1000"></div>
                                </div>

                                {{-- Mestre --}}
                                <div class="col-md-6 position-relative">
                                    <label class="form-label small fw-bold text-muted">{{ __('MESTRE DE TORRA') }}</label>
                                    <input type="text" id="ajax-mestre-search" class="form-control" placeholder="{{ __('Pesquisar...') }}" autocomplete="off">
                                    <input type="hidden" name="mestre_user_id" id="mestre_id_val">
                                    <div id="mestre-res" class="list-group position-absolute w-100 shadow d-none" style="z-index:1000"></div>
                                </div>

                                {{-- Máquina e Capacidade --}}
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">{{ __('TORRADOR') }}</label>
                                    <select name="machine_id" id="select-machine" class="form-select" required>
                                        <option value="" selected disabled>{{ __('Escolha a máquina...') }}</option>
                                        @foreach($machines as $m)
                                        <option value="{{ $m->id }}" data-min="{{ $m->min_capacity }}" data-max="{{ $m->max_capacity }}">{{ $m->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">{{ __('PONTO DE COR') }}</label>
                                    <select name="roast_level" class="form-select">
                                        <option value="Torra Clara">{{ __('Torra Clara') }}</option>
                                        <option value="Torra Média-Clara">{{ __('Torra Média-Clara') }}</option>
                                        <option selected value="Torra Média">{{ __('Torra Média') }}</option>
                                        <option value="Torra Média-Escura">{{ __('Torra Média-Escura') }}</option>
                                        <option value="Torra Escura">{{ __('Torra Escura') }}</option>
                                    </select>
                                </div>

                                {{-- Pesos --}}
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-primary">{{ __('PESO TOTAL (KG)') }}</label>
                                    <input type="number" name="total_weight" id="in-total" step="0.01" min="0.01" value="{{ old('total_weight') }}" class="form-control fw-bold border-primary" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-primary">{{ __('PESO POR CICLO PADRÃO (KG)') }}</label>
                                    <input type="number" name="partial_weight" id="in-partial" step="0.01" min="0.01" value="{{ old('partial_weight') }}" class="form-control fw-bold border-primary" required>
                                </div>
                            </div>
                        </div>

                        {{-- Coluna de planejamento da torra --}}
                        <div class="col-lg-4">
                            <div class="h-100 bg-light p-3 rounded-3 border">
                                <h6 class="small fw-bold text-uppercase opacity-50 mb-3">{{ __('Assistente de Torra') }}</h6>
                                <div id="calc-summary" class="text-center py-4 text-muted small">{{ __('Defina máquina e pesos para calcular.') }}</div>
                                <div id="calc-details" class="d-none">
                                    <div class="p-3 bg-white shadow-sm rounded border-start border-4 border-primary mb-2">
                                        <div class="h3 fw-bold mb-0" id="res-ciclos">0</div>
                                        <div class="small fw-bold text-uppercase opacity-50">{{ __('Ciclos Totais') }}</div>
                                    </div>

                                    {{-- Info de Torra Quebrada --}}
                                    <div id="box-quebrada" class="p-2 mb-2 border rounded bg-white d-none">
                                        <small class="text-muted fw-bold d-block" style="font-size: 0.6rem;">{{ __('TORRA PARCIAL (FINAL)') }}</small>
                                        <span id="val-quebrada" class="fw-bold text-dark">0.00 kg</span>
                                    </div>

                                    <div id="alert-machine" class="alert alert-danger p-2 small d-none">{{ __('Ciclo padrão fora do limite!') }}</div>
                                    <div id="alert-remainder" class="alert alert-danger p-2 small d-none">{{ __('A torra parcial está fora do limite da máquina!') }}</div>
                                    <div id="alert-stock" class="alert alert-danger p-2 small d-none">{{ __('O peso solicitado excede o saldo do lote.') }}</div>
                                </div>
                                <textarea name="notes" class="form-control mt-3" rows="3" maxlength="4000" placeholder="{{ __('Observações...') }}">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-3 pt-0">
                    <button type="submit" id="btn-submit" class="btn btn-success w-100 rounded-pill fw-bold" disabled>{{ __('LANÇAR DEMANDA NO KANBAN') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentLotWeight = 0;
    const searchResults = $('#lot-res, #profile-res, #mestre-res');

    $('#ajax-lot-search').on('input', function() {
        $('#lot_id_val').val('');
        currentLotWeight = 0;
        $('#display-stock').text('0');
        calc();
        let q = $(this).val();
        if(q.length < 2) return $('#lot-res').addClass('d-none');
        $.get("{{ route('roasting.search.lots') }}", { q }, function(data) {
            const options = data.map(lot => $('<button>', {
                type: 'button', class: 'list-group-item list-group-item-action sel-lot',
                'data-id': lot.id, 'data-weight': lot.total_weight,
            }).text(lot.reference + ' - ' + lot.origin)[0]);
            $('#lot-res').empty().append(options).toggleClass('d-none', !options.length);
        });
    });

    $(document).on('click', '.sel-lot', function() {
        currentLotWeight = $(this).data('weight');
        $('#ajax-lot-search').val($(this).text());
        $('#lot_id_val').val($(this).data('id'));
        $('#display-stock').text(currentLotWeight);
        $('#lot-res').addClass('d-none');
        calc();
    });

    $('#ajax-profile-search').on('input', function() {
        $('#profile_id_val').val('');
        calc();
        let q = $(this).val();
        if(q.length < 1) return $('#profile-res').addClass('d-none');
        $.get("{{ route('roasting.search.profiles') }}", { q }, function(data) {
            const options = data.map(profile => $('<button>', {
                type: 'button', class: 'list-group-item list-group-item-action sel-prof',
                'data-id': profile.id, 'data-color': profile.color_hex,
            }).text(profile.name)[0]);
            $('#profile-res').empty().append(options).toggleClass('d-none', !options.length);
        });
    });

    $(document).on('click', '.sel-prof', function() {
        $('#ajax-profile-search').val($.trim($(this).text()));
        $('#profile_id_val').val($(this).data('id'));
        $('#color-indicator').css('background-color', $(this).data('color'));
        $('#profile-res').addClass('d-none');
        calc();
    });

    $('#ajax-mestre-search').on('input', function() {
        $('#mestre_id_val').val('');
        calc();
        let q = $(this).val();
        if(q.length < 2) return $('#mestre-res').addClass('d-none');
        $.get("{{ route('roasting.search.mestres') }}", { q }, function(data) {
            const options = data.map(operator => $('<button>', {
                type: 'button', class: 'list-group-item list-group-item-action sel-mestre', 'data-id': operator.id,
            }).text(operator.name)[0]);
            $('#mestre-res').empty().append(options).toggleClass('d-none', !options.length);
        });
    });

    $(document).on('click', '.sel-mestre', function() {
        $('#ajax-mestre-search').val($(this).text());
        $('#mestre_id_val').val($(this).data('id'));
        $('#mestre-res').addClass('d-none');
        calc();
    });

    $('#select-machine').change(function() { 
        calc();
    });

    $('#in-total, #in-partial').on('input', calc);

    function calc() {
        const total = parseFloat($('#in-total').val()) || 0;
        const partial = parseFloat($('#in-partial').val()) || 0;
        const machine = $('#select-machine option:selected');
        const min = parseFloat(machine.data('min'));
        const max = parseFloat(machine.data('max'));

        if(total > 0) {
            $('#display-delta').text(`-${total.toFixed(2)}`).removeClass('d-none');
        } else {
            $('#display-delta').addClass('d-none');
        }

        if(total > 0 && partial > 0) {
            $('#calc-summary').addClass('d-none');
            $('#calc-details').removeClass('d-none');
            
            const totalHundredths = Math.round(total * 100);
            const partialHundredths = Math.round(partial * 100);
            const ciclosInteiros = Math.floor(totalHundredths / partialHundredths);
            const sobra = (totalHundredths % partialHundredths) / 100;
            
            // Total de batidas no torrador
            $('#res-ciclos').text(sobra > 0 ? ciclosInteiros + 1 : ciclosInteiros);

            // Exibe box de torra quebrada se houver sobra significativa
            if(sobra > 0) {
                $('#box-quebrada').removeClass('d-none');
                $('#val-quebrada').text(sobra.toFixed(2) + ' kg');
            } else {
                $('#box-quebrada').addClass('d-none');
            }

            const hasRemainder = sobra > 0;
            const machineLimitError = (partial < min || partial > max || partial > total);
            // A carga restante também precisa ficar dentro dos limites da máquina.
            const remainderLimitError = hasRemainder && (sobra < min || sobra > max);
            const stockError = Boolean($('#lot_id_val').val()) && total > currentLotWeight;

            // Controle de alertas
            if (machineLimitError) $('#alert-machine').removeClass('d-none'); else $('#alert-machine').addClass('d-none');
            if (remainderLimitError) $('#alert-remainder').removeClass('d-none'); else $('#alert-remainder').addClass('d-none');

            $('#alert-stock').toggleClass('d-none', !stockError);
            const complete = $('#lot_id_val').val() && $('#profile_id_val').val() && $('#mestre_id_val').val() && machine.val();
            $('#btn-submit').prop('disabled', !complete || machineLimitError || remainderLimitError || stockError);

        } else {
            $('#calc-summary').removeClass('d-none');
            $('#calc-details').addClass('d-none');
            $('#btn-submit').prop('disabled', true);
        }
    }

    $(document).on('click', function(e) {
        if (!$(e.target).closest('#modalCreateRoast .position-relative').length) {
            searchResults.addClass('d-none');
        }
    });
    $('#modalCreateRoast form').on('submit', function() {
        $('#btn-submit').prop('disabled', true);
    });
    @if($errors->roastDemand->any())
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCreateRoast')).show();
    @endif
});
</script>
