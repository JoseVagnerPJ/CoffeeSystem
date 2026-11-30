@php
    $labels = [
        'title' => __('Nome da Mesa'),
        'cup_nickname' => __('Apelido da Xícara'),
        'cupping_profile_id' => __('Perfil de Prova (Protocolo)'),
        'start_date' => __('Data inicial'),
        'end_date' => __('Data final'),
        'status' => __('Status'),
        'min_participants' => __('Mín. Provadores'),
        'min_score' => __('Média de notas mínima'),
        'max_score' => __('Média de notas máxima'),
    ];
    $reportFilters = [];
    foreach ($labels as $key => $label) {
        if (!isset($labFilters[$key])) {
            continue;
        }
        $value = $labFilters[$key];
        $reportFilters[$label] = match ($key) {
            'cupping_profile_id' => $profiles->firstWhere('id', $value)?->name ?? '#' . $value,
            'start_date', 'end_date' => \Carbon\CarbonImmutable::parse($value)->format(__('d/m/Y')),
            'status' => $value === 'aberto' ? __('Aberto') : __('Finalizado'),
            'min_participants' => \App\Support\LocalizedNumber::format($value, 0),
            'min_score', 'max_score' => \App\Support\LocalizedNumber::format($value, 2),
            default => $value,
        };
    }
@endphp

@include('reports.print-filters', ['tableId' => 'mesasTable', 'reportFilters' => $reportFilters])
