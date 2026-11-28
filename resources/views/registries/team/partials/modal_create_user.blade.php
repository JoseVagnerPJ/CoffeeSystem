<div class="modal fade" id="modalCreateUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" style="color: var(--q-coffee-ink, var(--coffee-brown));">{{ __('Novo Colaborador') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="{{ route('registries.team.storeUser') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        {{-- Upload de Foto --}}
                        <div class="col-12 text-center mb-2">
                            <label class="info-label d-block text-center mb-2">{{ __('Foto do Perfil') }}</label>
                            <label for="new_user_photo" class="bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto mb-2 shadow-sm" style="width: 80px; height: 80px; cursor: pointer; border: 2px dashed var(--q-border, #ddd); overflow: hidden;">
                                <i class="bi bi-person-plus text-muted fs-3" id="photo-preview-icon"></i>
                                <img id="photo-preview" class="w-100 h-100 d-none" style="object-fit: cover;">
                                <input type="file" name="photo" id="new_user_photo" class="d-none" accept="image/*" onchange="previewImage(this)">
                            </label>
                            <small class="text-muted" style="font-size: 0.6rem;">{{ __('Opcional (Máx 20MB)') }}</small>
                        </div>

                        <div class="col-12">
                            <label class="info-label">{{ __('Nome Completo') }}</label>
                            <input type="text" name="name" class="form-control bg-light border-0 p-3" placeholder="{{ __('Nome do funcionário') }}" required style="border-radius: 10px;">
                        </div>

                        <div class="col-md-6">
                            <label class="info-label">{{ __('Usuário (Login)') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-0 text-muted">@</span>
                                <input type="text" name="username" class="form-control bg-light border-0 p-3" placeholder="joao.silva" required style="border-radius: 0 10px 10px 0;">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="info-label">{{ __('Senha Inicial') }}</label>
                            <input type="password" name="password" class="form-control bg-light border-0 p-3" required style="border-radius: 10px;">
                        </div>

                        <div class="col-12">
                            <label class="info-label">{{ __('Perfil de Acesso') }}</label>
                            <select name="profile_id" class="form-select bg-light border-0 p-3" required style="border-radius: 10px;">
                                <option value="" selected disabled>{{ __('Selecione um nível...') }}</option>
                                @foreach($profiles as $profile)
                                    @php
                                        $isDevProfile = ($profile->name === 'Desenvolvedor' || (isset($profile->permissions['dev_access']) && $profile->permissions['dev_access']));
                                        
                                        $canAssign = true;
                                        
                                        // Quem não tem acesso total só pode escolher perfis com permissões que já possui.
                                        if (!$isDevProfile && !auth()->user()->hasPermission('all_access')) {
                                            if ($profile->permissions) {
                                                foreach ($profile->permissions as $permissionKey => $isEnabled) {
                                                    // Se o perfil alvo tiver uma permissão ativada que o criador NÃO tem, ele não pode atribuir
                                                    if ($isEnabled && !auth()->user()->hasPermission($permissionKey)) {
                                                        $canAssign = false;
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    @endphp

                                    {{-- Só exibe se não for Dev e se passar no teste de hierarquia --}}
                                    @if(!$isDevProfile && $canAssign)
                                        <option value="{{ $profile->id }}">{{ $profile->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                    <button type="submit" class="btn text-white fw-bold px-4" style="background-color: var(--coffee-brown); border-radius: 10px;">{{ __('Salvar Colaborador') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                const img = document.getElementById('photo-preview');
                const icon = document.getElementById('photo-preview-icon');
                img.src = e.target.result;
                img.classList.remove('d-none');
                if(icon) icon.classList.add('d-none');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>