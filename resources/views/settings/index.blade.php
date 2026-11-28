@extends('layouts.app')

@section('title', __('Configurações'))

@section('content')
<div class="container-fluid py-3 py-md-4">
    <h1 class="h3 fw-bold mb-4">{{ __('Configurações') }}</h1>

    @if(session('interface_preferences_saved'))
        <div class="alert alert-success" role="status">{{ __('Preferências salvas.') }}</div>
    @endif

    <form action="{{ route('settings.update') }}" method="POST">
        @csrf
        @method('PATCH')

        <div class="row g-3">
            <div class="col-xl-9">
                <div class="card h-100 border-0 shadow-sm rounded-4">
                    <fieldset class="card-body p-3 p-sm-4">
                        <legend class="h5 fw-bold mb-3">{{ __('Paleta de cores') }}</legend>

                        @php
                            $palettes = [
                                ['Claro', 'sun', 'light', [
                                    'light' => 'Café clássico',
                                    'light-sage' => 'Verde sálvia',
                                    'light-slate' => 'Azul ardósia',
                                ]],
                                ['Escuro', 'moon-stars', 'dark', [
                                    'dark' => 'Café torrado',
                                    'dark-forest' => 'Verde floresta',
                                    'dark-graphite' => 'Grafite',
                                ]],
                            ];
                        @endphp

                        @foreach($palettes as [$group, $icon, $mode, $options])
                            <div class="{{ $loop->last ? 'mt-4' : '' }}" role="group" aria-labelledby="palette-{{ $mode }}">
                                <h2 id="palette-{{ $mode }}" class="h6 fw-bold mb-2">
                                    <i class="bi bi-{{ $icon }} me-1" aria-hidden="true"></i> {{ __($group) }}
                                </h2>
                                <div class="row row-cols-2 row-cols-lg-3 g-2">
                                    @foreach($options as $value => $label)
                                        <div class="col">
                                            <label class="palette-option rounded-3 border p-2 h-100" for="theme-{{ $value }}">
                                                <span class="palette-preview rounded-2" data-bs-theme="{{ $mode }}" data-interface-palette="{{ $value }}" aria-hidden="true">
                                                    <span></span>
                                                    <span></span>
                                                </span>
                                                <span class="d-flex align-items-center gap-2 px-1 pt-2 small fw-semibold">
                                                    <input class="form-check-input float-none m-0 flex-shrink-0" type="radio" name="theme" id="theme-{{ $value }}" value="{{ $value }}" {{ old('theme', $interfacePalette) === $value ? 'checked' : '' }}>
                                                    {{ __($label) }}
                                                </span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        @error('theme') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                    </fieldset>
                </div>
            </div>

            <div class="col-xl-3">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-3 p-sm-4">
                        <label class="h5 fw-bold mb-3" for="interface-locale">{{ __('Idioma') }}</label>
                        <select id="interface-locale" name="locale" class="form-select">
                            <option value="pt_BR" lang="pt-BR" {{ old('locale', app()->getLocale()) === 'pt_BR' ? 'selected' : '' }}>Português (Brasil)</option>
                            <option value="en" lang="en" {{ old('locale', app()->getLocale()) === 'en' ? 'selected' : '' }}>English</option>
                        </select>
                        @error('locale') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-dark rounded-3 px-4">{{ __('Salvar preferências') }}</button>
        </div>
    </form>
</div>
@endsection
