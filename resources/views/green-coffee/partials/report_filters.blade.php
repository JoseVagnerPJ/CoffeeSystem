@php
    $labels = [
        'search' => __('Busca'),
        'reference' => __('Referência'),
        'supplier' => __('Fornecedor'),
        'profile' => __('Perfil Sensorial'),
        'origin_type' => __('Tipo de fornecedor'),
        'process' => __('Processo'),
        'location_status' => __('Endereçamento'),
        'location_row' => __('Fileira'),
        'location_position' => __('Posição'),
        'date_start' => __('Recebido a partir de'),
        'date_end' => __('Recebido até'),
        'min_weight' => __('Peso mínimo (kg)'),
        'max_weight' => __('Peso máximo (kg)'),
        'min_bags' => __('Mínimo de sacas'),
        'max_bags' => __('Máximo de sacas'),
    ];
    $reportFilters = [];
    foreach ($labels as $key => $label) {
        if (!isset($stockFilters[$key])) {
            continue;
        }
        $value = $stockFilters[$key];
        $reportFilters[$label] = match ($key) {
            'profile' => $perfis->firstWhere('id', $value)?->name ?? '#' . $value,
            'origin_type' => $stockOriginTypes[$value],
            'location_status' => $value === 'addressed' ? __('Com endereço') : __('Sem endereço'),
            'location_row' => strtoupper($value),
            'date_start', 'date_end' => \Carbon\CarbonImmutable::parse($value)->format(__('d/m/Y')),
            'min_weight', 'max_weight' => \App\Support\LocalizedNumber::format($value, 2),
            'min_bags', 'max_bags' => \App\Support\LocalizedNumber::format($value, 0),
            default => $value,
        };
    }
@endphp

@include('reports.print-filters', ['tableId' => 'stockLotsTable', 'reportFilters' => $reportFilters])
