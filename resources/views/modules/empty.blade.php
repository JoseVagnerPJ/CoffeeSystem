@extends('layouts.app')

@section('title', __($module['label']))

@section('content')
<div class="container-fluid py-3">
    <div class="card border shadow-sm p-4">
        <h1 class="h4 fw-bold mb-2">
            <i class="bi {{ $module['icon'] }} me-2" aria-hidden="true"></i>{{ __($module['label']) }}
        </h1>
        <p class="text-muted mb-0">{{ __('Este módulo ainda não tem opções operacionais.') }}</p>
    </div>
</div>
@endsection
