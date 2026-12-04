@php
    use App\Support\SensoryDescriptors;
    $families = $catalog['families'];
    $counts = SensoryDescriptors::counts($reviews);
    [$inner, $middle, $outer, $labels] = SensoryDescriptors::wheelLayout($families, $counts);
@endphp
<figure class="sensory-wheel-panel attribute-panel border rounded-3 p-3 mb-4">
    <figcaption class="h6 fw-bold mb-3">{{ __('Roda de sabores') }}</figcaption>
    <div class="sensory-wheel-layout">
        <div class="sensory-wheel-graphic" aria-hidden="true"
            style="--sensory-inner: {{ $inner }}; --sensory-middle: {{ $middle }}; --sensory-outer: {{ $outer }};">
            <div class="sensory-wheel-middle"></div>
            <div class="sensory-wheel-inner"></div>
            <div class="sensory-wheel-center"><i class="bi bi-cup-hot"></i></div>
            @foreach($labels as $label)
                <span @class(['sensory-wheel-label', 'sensory-wheel-label-active' => $label['active']])
                    style="--label-x: {{ $label['x'] }}%; --label-y: {{ $label['y'] }}%; --label-rotation: {{ $label['rotation'] }}deg; --label-width: {{ $label['width'] }}%; --label-font: {{ $label['font'] }}cqw;">{{ $label['text'] }}</span>
            @endforeach
        </div>
        <div>
            @forelse($counts ? array_filter($families, fn ($family) => array_intersect_key($family['notes'], $counts)) : [] as $family)
                <div class="mb-2 small">
                    <span class="sensory-wheel-swatch" aria-hidden="true" style="background-color: {{ $family['color'] }}"></span>
                    <strong>{{ $family['label'] }}</strong>
                    @foreach(array_intersect_key($family['notes'], $counts) as $key => $label)
                        <span class="d-inline-block ms-1">{{ $label }}{{ count($reviews) > 1 ? ' (' . $counts[$key] . '/' . count($reviews) . ')' : '' }}</span>
                    @endforeach
                </div>
            @empty
                <p class="small mb-0">{{ __('Nenhum descritor registrado.') }}</p>
            @endforelse
            @if($counts && count($reviews) > 1)
                <p class="small text-muted mb-0">{{ __('Os números indicam quantos provadores registraram cada descritor.') }}</p>
            @endif
        </div>
    </div>
</figure>
