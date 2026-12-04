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
                ], 'wheel_groups' => [
                    __('Cítricas') => ['orange', 'lemon'],
                    __('Frutas vermelhas') => ['red_berries'],
                    __('Outras frutas') => ['stone_fruit', 'tropical'],
                    __('Frutas secas') => ['dried_fruit'],
                ]],
                'flowers' => ['label' => __('Floral'), 'color' => '#8a66a6', 'notes' => [
                    'jasmine' => __('Jasmim'), 'rose' => __('Rosa'), 'orange_blossom' => __('Flor de laranjeira'),
                ], 'wheel_groups' => [
                    __('Flores') => ['jasmine', 'rose', 'orange_blossom'],
                ]],
                'sweet' => ['label' => __('Doce'), 'color' => '#a5672b', 'notes' => [
                    'honey' => __('Mel'), 'caramel' => __('Caramelo'), 'brown_sugar' => __('Açúcar mascavo'), 'vanilla' => __('Baunilha'),
                ], 'wheel_groups' => [
                    __('Açúcares') => ['honey', 'caramel', 'brown_sugar'],
                    __('Aromas doces') => ['vanilla'],
                ]],
                'cocoa' => ['label' => __('Cacau e castanhas'), 'color' => '#78543e', 'notes' => [
                    'chocolate' => __('Chocolate'), 'cocoa' => __('Cacau'), 'almond' => __('Amêndoa'), 'hazelnut' => __('Avelã'),
                ], 'wheel_groups' => [
                    __('Cacau') => ['chocolate', 'cocoa'],
                    __('Castanhas') => ['almond', 'hazelnut'],
                ]],
                'spices' => ['label' => __('Especiarias e torra'), 'color' => '#a34f38', 'notes' => [
                    'cinnamon' => __('Canela'), 'clove' => __('Cravo'), 'cereal' => __('Cereal tostado'),
                ], 'wheel_groups' => [
                    __('Especiarias') => ['cinnamon', 'clove'],
                    __('Tostado') => ['cereal'],
                ]],
                'herbal' => ['label' => __('Herbal e fermentado'), 'color' => '#51764b', 'notes' => [
                    'herbal' => __('Herbal'), 'black_tea' => __('Chá preto'), 'wine' => __('Vínico'), 'fermented' => __('Fermentado'),
                ], 'wheel_groups' => [
                    __('Vegetal') => ['herbal', 'black_tea'],
                    __('Fermentado') => ['wine', 'fermented'],
                ]],
                'acidity' => ['label' => __('Acidez'), 'color' => '#9a751e', 'notes' => [
                    'citric' => __('Cítrica'), 'malic' => __('Málica'), 'tartaric' => __('Tartárica'),
                    'lactic' => __('Láctica'), 'acetic' => __('Acética'), 'phosphoric' => __('Fosfórica'),
                ], 'wheel_groups' => [
                    __('Acidez frutada') => ['citric', 'malic', 'tartaric'],
                    __('Outras acidezes') => ['lactic', 'acetic', 'phosphoric'],
                ]],
                'texture' => ['label' => __('Textura e estrutura'), 'color' => '#427b83', 'notes' => [
                    'silky' => __('Sedoso'), 'creamy' => __('Cremoso'), 'juicy' => __('Suculento'), 'tea_like' => __('Leve como chá'),
                    'dense' => __('Denso'), 'astringent' => __('Adstringente'), 'long' => __('Persistente'),
                    'harmonious' => __('Harmonioso'), 'complex' => __('Complexo'), 'delicate' => __('Delicado'),
                ], 'wheel_groups' => [
                    __('Textura') => ['silky', 'creamy', 'juicy', 'tea_like', 'dense', 'astringent'],
                    __('Estrutura') => ['long', 'harmonious', 'complex', 'delicate'],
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
        $inner = $middle = $outer = $labels = [];
        $noteCount = array_sum(array_map(fn ($family) => count($family['notes']), $families));
        $step = 360 / max(1, $noteCount);
        $neutral = 'var(--sensory-neutral)';
        $start = 0;
        $segment = static function (array &$ring, string $color, float $angle, float $step): void {
            $gap = min(1.1, $step * .14) / 2;
            $begin = $angle + $gap;
            $next = $angle + $step;
            $end = $next - $gap;
            $ring[] = "transparent {$angle}deg {$begin}deg";
            $ring[] = "$color {$begin}deg {$end}deg";
            $ring[] = "transparent {$end}deg {$next}deg";
        };
        foreach ($families as $family) {
            $color = $family['color'];
            $familyNotes = $family['notes'];
            $familySweep = count($familyNotes) * $step;
            $active = (bool) array_intersect_key($familyNotes, $counts);
            $segment($inner, $active ? $color : $neutral, $start, $familySweep);
            $labels[] = self::wheelLabel($family['label'], $start + $familySweep / 2, $familySweep, 17.5, 9, $active);

            foreach ($family['wheel_groups'] ?? [$family['label'] => array_keys($familyNotes)] as $group => $keys) {
                $groupSweep = count($keys) * $step;
                $active = (bool) array_intersect($keys, array_keys($counts));
                $segment($middle, $active ? $color : $neutral, $start, $groupSweep);
                $labels[] = self::wheelLabel($group, $start + $groupSweep / 2, $groupSweep, 27.75, 10, $active);

                foreach ($keys as $key) {
                    $active = isset($counts[$key]);
                    $segment($outer, $active ? $color : $neutral, $start, $step);
                    $labels[] = self::wheelLabel($familyNotes[$key], $start + $step / 2, $step, 41.5, 15.5, $active);
                    $start += $step;
                }
            }
        }
        return [
            'conic-gradient(' . implode(', ', $inner) . ')',
            'conic-gradient(' . implode(', ', $middle) . ')',
            'conic-gradient(' . implode(', ', $outer) . ')',
            $labels,
        ];
    }

    private static function wheelLabel(string $text, float $angle, float $sweep, float $radius, float $width, bool $active): array
    {
        $radians = deg2rad($angle);
        $words = explode(' ', $text);
        $longestWord = max(array_map('mb_strlen', $words));
        $font = min(2.5, ($width - .4) / ($longestWord * .58));
        $lines = min(count($words), ceil(mb_strlen($text) * $font * .61 / $width));
        $height = 2 * $radius * sin(deg2rad($sweep / 2)) * .88;
        return [
            'text' => $text,
            'x' => round(50 + $radius * sin($radians), 3),
            'y' => round(50 - $radius * cos($radians), 3),
            'rotation' => round($angle > 180 ? $angle - 270 : $angle - 90, 3),
            'width' => $width,
            'font' => round(min($font, $height / ($lines * 1.05)), 2),
            'active' => $active,
        ];
    }
}
