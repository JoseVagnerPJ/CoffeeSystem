{{-- MODAL: CRIAR PERFIL DE ACESSO COM TRAVA DE HIERARQUIA --}}
<div class="modal fade" id="modalCreateProfile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Configurar Nível de Acesso Detalhado') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            
            <form action="{{ route('registries.team.storeProfile') }}" method="POST" id="formCreateProfile">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-4">
                        <label class="info-label">{{ __('Nome do Cargo / Nível') }}</label>
                        <input type="text" name="name" class="form-control bg-light border-0 p-3" 
                               placeholder="{{ __('Ex: Mestre de Torra, Auxiliar de Laboratório...') }}" required style="border-radius: 10px;">
                    </div>

                    {{-- CONTROLES ESPECIAIS --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="alert d-flex align-items-center h-100 mb-0 shadow-sm" style="background-color: var(--q-surface, #f0f4f8); border: 1px solid var(--q-border, #d1d9e0); border-radius: 12px;">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="permissions[dev_access]" value="1" id="perm_dev" disabled>
                                    <label class="form-check-label fw-bold text-secondary ms-2" for="perm_dev">
                                        <i class="bi bi-code-slash me-1"></i> {{ __('DESENVOLVEDOR (Bloqueado)') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            {{-- APENAS QUEM JÁ É MASTER PODE CRIAR OUTRO MASTER --}}
                            @if(auth()->user()->hasPermission('all_access'))
                                <div class="alert d-flex align-items-center h-100 mb-0 shadow-sm" style="background-color: var(--q-warning-surface, #fcf8e3); border: 1px solid var(--q-border, #faebcc); border-radius: 12px;">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input master-switch" type="checkbox" name="permissions[all_access]" value="1" id="perm_all">
                                        <label class="form-check-label fw-bold text-dark ms-2" for="perm_all">
                                            <i class="bi bi-star-fill text-warning me-1"></i> {{ __('CONTROLE TOTAL') }}
                                        </label>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="row g-4">
                        {{-- MÓDULO: ESTOQUE VERDE --}}
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border h-100 attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase text-primary mb-3"><i class="bi bi-box-seam me-2"></i>{{ __('Estoque Verde') }}</h6>
                                @if(auth()->user()->hasPermission('green_coffee_full'))
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[green_coffee_full]" value="1" id="gc_full">
                                        <label class="form-check-label small fw-bold" for="gc_full">{{ __('Recebimento e Operação (Total)') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('green_coffee_view'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[green_coffee_view]" value="1" id="gc_view">
                                        <label class="form-check-label small" for="gc_view">{{ __('Somente Visualização') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- MÓDULO: LABORATÓRIO --}}
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border h-100 attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase text-info mb-3"><i class="bi bi-microscope me-2"></i>{{ __('Laboratório') }}</h6>
                                @if(auth()->user()->hasPermission('lab_full'))
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[lab_full]" value="1" id="lb_full">
                                        <label class="form-check-label small fw-bold" for="lb_full">{{ __('Cientista (Acesso Total)') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('lab_view'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[lab_view]" value="1" id="lb_view">
                                        <label class="form-check-label small" for="lb_view">{{ __('Visualização (Sem exclusão)') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- MÓDULO: TORREFAÇÃO --}}
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border h-100 attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase mb-3"><i class="bi bi-fire me-2" aria-hidden="true"></i>{{ __('Torrefação') }}</h6>
                                @if(auth()->user()->hasPermission('roast_full'))
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[roast_full]" value="1" id="roast_full">
                                        <label class="form-check-label small fw-bold" for="roast_full">{{ __('Mestre de Torra (Controle)') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('roast_view'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[roast_view]" value="1" id="roast_view">
                                        <label class="form-check-label small" for="roast_view">{{ __('Acompanhamento de Torras') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- MÓDULO: EQUIPE --}}
                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border h-100 attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase text-danger mb-3"><i class="bi bi-people me-2"></i>{{ __('Gestão de Equipe') }}</h6>
                                @if(auth()->user()->hasPermission('team_full'))
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[team_full]" value="1" id="tm_full">
                                        <label class="form-check-label small fw-bold" for="tm_full">{{ __('Acesso Total (Admin)') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('team_user_only') || auth()->user()->hasPermission('team_full'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[team_user_only]" value="1" id="tm_user">
                                        <label class="form-check-label small" for="tm_user">{{ __('Apenas Criação de Usuários') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="col-12"><hr class="opacity-10"></div>
                        
                        {{-- SEÇÃO: CADASTROS BÁSICOS --}}
                        <div class="col-md-3">
                            <div class="p-3 rounded-3 border attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase text-dark mb-3">{{ __('Fornecedores') }}</h6>
                                @if(auth()->user()->hasPermission('supplier_full'))
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[supplier_full]" value="1" id="sup_full">
                                        <label class="form-check-label small fw-bold" for="sup_full">{{ __('Editor Total') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('supplier_view'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[supplier_view]" value="1" id="sup_view">
                                        <label class="form-check-label small" for="sup_view">{{ __('Visualização') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="p-3 rounded-3 border h-100 attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase text-primary mb-3"><i class="bi bi-tree me-2" aria-hidden="true"></i>{{ __('Fazendas e Talhões') }}</h6>
                                @if(auth()->user()->hasPermission('farm_full'))
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[farm_full]" value="1" id="farm_full">
                                        <label class="form-check-label small fw-bold" for="farm_full">{{ __('Editor Total') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('farm_view'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[farm_view]" value="1" id="farm_view">
                                        <label class="form-check-label small" for="farm_view">{{ __('Visualização') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- REPETIR A MESMA LÓGICA PARA AMOSTRAS, EQUIPAMENTOS E SENSOREAIS --}}
                        <div class="col-md-3">
                            <div class="p-3 rounded-3 border attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase text-dark mb-3">{{ __('Amostras') }}</h6>
                                @if(auth()->user()->hasPermission('sample_full'))
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[sample_full]" value="1" id="sam_full">
                                        <label class="form-check-label small fw-bold" for="sam_full">{{ __('Editor Total') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('sample_view'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[sample_view]" value="1" id="sam_view">
                                        <label class="form-check-label small" for="sam_view">{{ __('Visualização') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="p-3 rounded-3 border attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase text-dark mb-3">{{ __('Equipamentos') }}</h6>
                                @if(auth()->user()->hasPermission('machine_full'))
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[machine_full]" value="1" id="mac_full">
                                        <label class="form-check-label small fw-bold" for="mac_full">{{ __('Editor Total') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('machine_view'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[machine_view]" value="1" id="mac_view">
                                        <label class="form-check-label small" for="mac_view">{{ __('Visualização') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="p-3 rounded-3 border attribute-panel module-box shadow-sm">
                                <h6 class="fw-bold small text-uppercase text-dark mb-3">{{ __('Perfis Sensoriais') }}</h6>
                                @if(auth()->user()->hasPermission('sensory_full'))
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input parent-switch" type="checkbox" name="permissions[sensory_full]" value="1" id="sen_full">
                                        <label class="form-check-label small fw-bold" for="sen_full">{{ __('Editor Total') }}</label>
                                    </div>
                                @endif
                                @if(auth()->user()->hasPermission('sensory_view'))
                                    <div class="form-check form-switch">
                                        <input class="form-check-input child-switch" type="checkbox" name="permissions[sensory_view]" value="1" id="sen_view">
                                        <label class="form-check-label small" for="sen_view">{{ __('Visualização') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- CONFIGURAÇÕES --}}
                        @if(auth()->user()->hasPermission('settings_edit'))
                        <div class="col-md-12">
                            <div class="p-3 rounded-3 border shadow-sm" style="background-color: var(--q-surface, #fdfdfd);">
                                <div class="form-check form-switch d-flex align-items-center">
                                    <input class="form-check-input" type="checkbox" name="permissions[settings_edit]" value="1" id="st_edit">
                                    <label class="form-check-label fw-bold text-dark ms-2" for="st_edit">
                                        <i class="bi bi-gear-fill me-1"></i> {{ __('MÓDULO CONFIGURAÇÕES: Editar informações da empresa e parâmetros globais') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn text-white fw-bold px-4" style="background-color: var(--coffee-brown); border-radius: 10px;">
                        {{ __('Salvar Nível de Acesso') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // A seleção total atua apenas nas permissões que o formulário oferece ao usuário.
    $('.master-switch').on('change', function() {
        let isChecked = $(this).is(':checked');
        $('#formCreateProfile .form-check-input:not(.master-switch):not(#perm_dev)').prop('checked', isChecked);
    });

    $('.parent-switch').on('change', function() {
        if ($(this).is(':checked')) {
            $(this).closest('.module-box').find('.child-switch').prop('checked', true);
        }
    });

    $('#formCreateProfile .form-check-input:not(.master-switch)').on('change', function() {
        if (!$(this).is(':checked')) {
            $('.master-switch').prop('checked', false);
        }
    });
});
</script>
