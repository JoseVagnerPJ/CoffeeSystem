<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; color: #28221e; font-size: 10px; }
        h1 { font-size: 20px; margin: 0 0 5px; color: #3e2723; }
        h2 { font-size: 14px; margin: 0 0 8px; }
        p { margin: 4px 0; }
        .masthead { border-bottom: 1px solid #9e8060; padding-bottom: 10px; margin-bottom: 14px; }
        .sample { border: 1px solid #d3c7ba; padding: 10px; margin-bottom: 12px; page-break-inside: avoid; }
        table { border-collapse: collapse; width: 100%; table-layout: fixed; margin: 8px 0; }
        th, td { border: 1px solid #d3c7ba; padding: 7px 3px; text-align: center; }
        th { background-color: #f2ebe3; }
    </style>
</head>
<body>
    <header class="masthead">
        <h1>{{ __('Ficha Técnica de Qualidade') }} - {{ $mesa->mainCompany->name }}</h1>
        <p><strong>{{ __('Mesa:') }}</strong> {{ $mesa->title }} · {{ $mesa->started_at
            ? \App\Support\OperationalTime::local($mesa->started_at)->format(__('d/m/Y H:i'))
            : $mesa->session_date->format(__('d/m/Y')) }}</p>
        <p><strong>{{ __('Provador:') }}</strong> {{ $user->name }}</p>
        <p>{{ __('Relatório gerado em:') }} {{ \App\Support\OperationalTime::now()->format(__('d/m/Y H:i')) }}</p>
    </header>

    @php
        $attributes = [
            'fragrance_aroma' => 'Aroma', 'flavor' => 'Sabor', 'aftertaste' => 'Retrogosto',
            'acidity' => 'Acidez', 'body' => 'Corpo', 'balance' => 'Equilíbrio',
            'uniformity' => 'Uniformidade', 'clean_cup' => 'Xícara Limpa', 'sweetness' => 'Doçura',
            'overall' => 'Geral', 'defects' => 'Defeitos', 'final_score' => 'Pontuação SCA',
        ];
    @endphp

    @forelse($evaluations as $cup)
        <section class="sample">
            <h2>#{{ $cup->item->position }} {{ $cup->item->nickname ?: $cup->item->sample?->name }}</h2>
            <table>
                <thead><tr>
                    @foreach($attributes as $label)
                        <th>{{ __($label) }}</th>
                    @endforeach
                </tr></thead>
                <tbody><tr>
                    @foreach($attributes as $key => $label)
                        <td>{{ \App\Support\LocalizedNumber::format($cup->$key ?? 0, 2) }}</td>
                    @endforeach
                </tr></tbody>
            </table>
            @if($cup->observations)
                <p><strong>{{ __('Observações') }}</strong> {{ $cup->observations }}</p>
            @endif
        </section>
    @empty
        <p>{{ __('Não existem dados a exibir') }}</p>
    @endforelse
</body>
</html>
