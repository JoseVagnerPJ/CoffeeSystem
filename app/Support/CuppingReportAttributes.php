<?php

namespace App\Support;

use App\Models\CuppingProfile;

class CuppingReportAttributes
{
    public static function map(): array
    {
        $labels = [
            'eval_fragrance' => __('Aroma'),
            'eval_flavor' => __('Sabor'),
            'eval_aftertaste' => __('Retro.'),
            'eval_acidity' => __('Acidez'),
            'eval_body' => __('Corpo'),
            'eval_balance' => __('Equil.'),
            'eval_uniformity' => __('Unif.'),
            'eval_clean_cup' => __('Xícara Limpa'),
            'eval_sweetness' => __('Doçura'),
            'eval_overall' => __('Geral'),
            'eval_defects' => __('Def.'),
        ];

        $attributes = [];
        foreach (CuppingProfile::SCORE_FIELDS + ['eval_defects' => 'defects'] as $key => $field) {
            $attributes[$key] = ['short' => $labels[$key], 'field' => $field];
        }

        return $attributes;
    }
}
