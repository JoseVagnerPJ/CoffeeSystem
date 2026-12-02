<?php

namespace App\Support;

use App\Models\Cup;
use App\Models\CuppingProfile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CuppingEvaluationData
{
    public static function sca(array $input, ?CuppingProfile $profile = null): array
    {
        $rules = [];
        $defaultsToSca = !$profile || $profile->supportsScaForm();
        foreach (CuppingProfile::SCORE_FIELDS as $flag => $field) {
            if (!$profile || $profile->$flag) {
                $countsCups = in_array($field, CuppingProfile::CUP_COUNT_FIELDS, true);
                if (!array_key_exists($field, $input) && ($defaultsToSca || ($countsCups && $profile?->isSensory()))) {
                    $input[$field] = $countsCups ? 10 : 6;
                }
                $rules[$field] = $countsCups
                    ? ['required', 'integer', Rule::in([0, 2, 4, 6, 8, 10])]
                    : ['required', 'numeric', 'between:6,10'];
            }
        }
        foreach (CuppingProfile::INTENSITY_FIELDS as $field => [$attributeFlag, $scaleFlag]) {
            if (!$profile || ($profile->$attributeFlag && $profile->$scaleFlag)) {
                $rules[$field] = ['required', 'integer', 'between:1,5'];
            }
        }
        if (!$profile || $profile->show_roast_level) {
            $rules['roast_level'] = ['required', 'integer', 'between:0,3'];
        }
        if (!$profile || $profile->eval_defects) {
            $rules['defects_cups'] = ['required', 'integer', 'between:0,5'];
            $rules['defects_intensity'] = ['required', 'integer', Rule::in([0, 2, 4])];
        }
        $data = Validator::make($input, $rules)->validate();

        if (isset($data['defects_cups']) && (($data['defects_cups'] > 0) !== ($data['defects_intensity'] > 0))) {
            throw ValidationException::withMessages(['defects_intensity' => __('Informe a intensidade quando houver defeitos.')]);
        }

        $data['captured_sca_fields'] = Cup::capturedScaFields($data);
        $data['defect_cups'] = $data['defects_cups'] ?? 0;
        $data['defect_intensity'] = $data['defects_intensity'] ?? 0;
        unset($data['defects_cups'], $data['defects_intensity']);

        return $data;
    }

    public static function quick(array $input): array
    {
        $data = Validator::make($input, [
            'quick_score' => 'required_without:beverage_classification|nullable|numeric|between:0,100',
            'beverage_classification' => 'required_without:quick_score|nullable|string|max:80',
            'affected_cups' => 'nullable|integer|between:1,65535|required_with:prepared_cups',
            'prepared_cups' => 'nullable|integer|between:1,65535',
            'all_cups_affected' => 'nullable|boolean',
        ])->validate();

        $classification = $data['beverage_classification'] ?? null;
        if (in_array($classification, ['Especial', 'Bebida Dura'], true)
            && (!isset($data['quick_score']) || $data['quick_score'] < 70)) {
            throw ValidationException::withMessages(['quick_score' => __('Informe uma nota geral de 70 a 100.')]);
        }
        if (isset($data['all_cups_affected'])) {
            if (!in_array($classification, ['Riado', 'Rio', 'Riozona'], true)
                || (!(bool) $data['all_cups_affected'] && !isset($data['affected_cups']))) {
                throw ValidationException::withMessages(['affected_cups' => __('Confira a classificação e a quantidade de xícaras afetadas.')]);
            }
            if ($data['all_cups_affected']) {
                $data['affected_cups'] = null;
                $data['prepared_cups'] = null;
            }
            $data['quick_score'] = null;
        }

        if (isset($data['affected_cups']) && (!isset($data['beverage_classification'])
            || (isset($data['prepared_cups']) && $data['affected_cups'] > $data['prepared_cups']))) {
            throw ValidationException::withMessages(['affected_cups' => __('Confira a classificação e a quantidade de xícaras afetadas.')]);
        }

        return $data + ['quick_score' => null, 'beverage_classification' => null, 'affected_cups' => null,
            'prepared_cups' => null, 'all_cups_affected' => null];
    }
}
