<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class SensoryDescriptors
{
    public static function catalog(): array
    {
        return [
            'families' => [
                'fruit' => ['label' => __('Frutado'), 'color' => '#aa4563', 'notes' => [
                    'orange' => __('Laranja'), 'lemon' => __('Limão'), 'red_berries' => __('Frutas vermelhas'),
                    'stone_fruit' => __('Frutas de caroço'), 'tropical' => __('Frutas tropicais'), 'dried_fruit' => __('Frutas secas'),
                ]],
                'flowers' => ['label' => __('Floral'), 'color' => '#8a66a6', 'notes' => [
                    'jasmine' => __('Jasmim'), 'rose' => __('Rosa'), 'orange_blossom' => __('Flor de laranjeira'),
                ]],
                'sweet' => ['label' => __('Doce'), 'color' => '#a5672b', 'notes' => [
                    'honey' => __('Mel'), 'caramel' => __('Caramelo'), 'brown_sugar' => __('Açúcar mascavo'), 'vanilla' => __('Baunilha'),
                ]],
                'cocoa' => ['label' => __('Cacau e castanhas'), 'color' => '#78543e', 'notes' => [
                    'chocolate' => __('Chocolate'), 'cocoa' => __('Cacau'), 'almond' => __('Amêndoa'), 'hazelnut' => __('Avelã'),
                ]],
                'spices' => ['label' => __('Especiarias e torra'), 'color' => '#a34f38', 'notes' => [
                    'cinnamon' => __('Canela'), 'clove' => __('Cravo'), 'cereal' => __('Cereal tostado'),
                ]],
                'herbal' => ['label' => __('Herbal e fermentado'), 'color' => '#51764b', 'notes' => [
                    'herbal' => __('Herbal'), 'black_tea' => __('Chá preto'), 'wine' => __('Vínico'), 'fermented' => __('Fermentado'),
                ]],
                'acidity' => ['label' => __('Acidez'), 'color' => '#9a751e', 'notes' => [
                    'citric' => __('Cítrica'), 'malic' => __('Málica'), 'tartaric' => __('Tartárica'),
                    'lactic' => __('Láctica'), 'acetic' => __('Acética'), 'phosphoric' => __('Fosfórica'),
                ]],
                'texture' => ['label' => __('Textura e estrutura'), 'color' => '#427b83', 'notes' => [
                    'silky' => __('Sedoso'), 'creamy' => __('Cremoso'), 'juicy' => __('Suculento'), 'tea_like' => __('Leve como chá'),
                    'dense' => __('Denso'), 'astringent' => __('Adstringente'), 'long' => __('Persistente'),
                    'harmonious' => __('Harmonioso'), 'complex' => __('Complexo'), 'delicate' => __('Delicado'),
                ]],
            ],
            'attributes' => [
                'fragrance_aroma' => ['label' => __('Descritores de fragrância e aroma'), 'families' => ['fruit', 'flowers', 'sweet', 'cocoa', 'spices', 'herbal']],
                'flavor' => ['label' => __('Descritores de sabor'), 'families' => ['fruit', 'flowers', 'sweet', 'cocoa', 'spices', 'herbal']],
                'aftertaste' => ['label' => __('Descritores de retrogosto'), 'families' => ['fruit', 'flowers', 'sweet', 'cocoa', 'spices', 'herbal'], 'notes' => ['long', 'astringent']],
                'acidity' => ['label' => __('Tipo de acidez'), 'families' => ['acidity']],
                'body' => ['label' => __('Textura do corpo'), 'notes' => ['silky', 'creamy', 'juicy', 'tea_like', 'dense', 'astringent']],
                'sweetness' => ['label' => __('Descritores de doçura'), 'families' => ['sweet', 'fruit']],
                'balance' => ['label' => __('Descritores de equilíbrio'), 'notes' => ['harmonious', 'complex', 'delicate']],
                'overall' => ['label' => __('Impressão geral'), 'notes' => ['harmonious', 'complex', 'delicate', 'long']],
            ],
        ];
    }

    public static function validate(array $input): array
    {
        $catalog = self::catalog();
        $result = [];
        foreach ($input as $field => $notes) {
            $groups = self::groupsFor($catalog, $field);
            if (!$groups || !is_array($notes)) {
                throw ValidationException::withMessages(['sensory_descriptors' => __('Os descritores sensoriais são inválidos.')]);
            }
            $allowed = array_merge(...array_values($groups));
            foreach ($notes as $note) {
                if (!is_string($note) || !isset($allowed[$note])) {
                    throw ValidationException::withMessages(['sensory_descriptors' => __('Os descritores sensoriais são inválidos.')]);
                }
            }
            if ($notes) {
                $result[$field] = array_values(array_unique($notes));
                sort($result[$field]);
            }
        }
        ksort($result);
        return $result;
    }

    public static function groupsFor(array $catalog, string $field): array
    {
        $attribute = $catalog['attributes'][$field] ?? [];
        $groups = [];
        foreach ($catalog['families'] as $key => $family) {
            $notes = in_array($key, $attribute['families'] ?? [], true)
                ? $family['notes']
                : array_intersect_key($family['notes'], array_flip($attribute['notes'] ?? []));
            if ($notes) {
                $groups[$family['label']] = $notes;
            }
        }
        return $groups;
    }

    public static function counts(iterable $evaluations): array
    {
        $counts = [];
        foreach ($evaluations as $evaluation) {
            foreach (array_unique(array_merge(...array_values($evaluation ?? []))) as $note) {
                $counts[$note] = ($counts[$note] ?? 0) + 1;
            }
        }
        return $counts;
    }

    public static function wheelLayout(array $families, array $counts): array
    {
        $inner = $outer = $labels = [];
        $familyAngle = 360 / max(1, count($families));
        $start = 0;
        $segment = static function (array &$ring, string $color, float $angle, float $step): void {
            $end = $angle + $step - min(1.1, $step * .14);
            $ring[] = "$color {$angle}deg {$end}deg";
            $next = $angle + $step;
            $ring[] = "transparent {$end}deg {$next}deg";
        };
        foreach ($families as $family) {
            $color = $family['color'];
            $muted = $color . '36';
            $active = array_intersect_key($family['notes'], $counts);
            $segment($inner, $active ? $color : $muted, $start, $familyAngle);
            $labels[] = self::wheelLabel($family['label'], $start + $familyAngle / 2, 25, (bool) $active, $familyAngle);
            if (!$active) {
                $segment($outer, $muted, $start, $familyAngle);
                $start += $familyAngle;
                continue;
            }
            $step = $familyAngle / count($active);
            $angle = $start;
            foreach ($active as $label) {
                $segment($outer, $color, $angle, $step);
                $labels[] = self::wheelLabel($label, $angle + $step / 2, 41.5, true, $step);
                $angle += $step;
            }
            $start += $familyAngle;
        }
        return [
            'conic-gradient(' . implode(', ', $inner) . ')',
            'conic-gradient(' . implode(', ', $outer) . ')',
            $labels,
        ];
    }

    private static function wheelLabel(string $text, float $angle, float $radius, bool $active, float $sweep): array
    {
        $radians = deg2rad($angle);
        return [
            'text' => $text,
            'x' => round(50 + $radius * sin($radians), 3),
            'y' => round(50 - $radius * cos($radians), 3),
            'rotation' => round($angle > 180 ? $angle - 270 : $angle - 90, 3),
            'scale' => round(max(.67, min(1, $sweep / 16)), 2),
            'active' => $active,
        ];
    }
}
