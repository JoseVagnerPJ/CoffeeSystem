<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CuppingProfile extends Model
{
    use HasFactory, BelongsToCompany;

    public const QUICK = 'quick';
    public const SCA = 'sca';
    public const SENSORY = 'sensory';
    public const MIN_SCA_SCORE = 60;
    public const CUP_COUNT_FIELDS = ['uniformity', 'clean_cup', 'sweetness'];

    // Relaciona as opções do perfil aos campos de pontuação da avaliação.
    public const SCORE_FIELDS = [
        'eval_fragrance' => 'fragrance_aroma',
        'eval_flavor' => 'flavor',
        'eval_aftertaste' => 'aftertaste',
        'eval_acidity' => 'acidity',
        'eval_body' => 'body',
        'eval_balance' => 'balance',
        'eval_uniformity' => 'uniformity',
        'eval_clean_cup' => 'clean_cup',
        'eval_sweetness' => 'sweetness',
        'eval_overall' => 'overall',
    ];

    public const TECHNICAL_FLAGS = [
        'eval_defects', 'show_roast_level', 'show_fragrance_scales', 'show_intensity_scales', 'show_defect_details',
    ];

    public const INTENSITY_FIELDS = [
        'fragrance_dry' => ['eval_fragrance', 'show_fragrance_scales'],
        'fragrance_break' => ['eval_fragrance', 'show_fragrance_scales'],
        'acidity_intensity' => ['eval_acidity', 'show_intensity_scales'],
        'body_level' => ['eval_body', 'show_intensity_scales'],
    ];

    public static function provisionDefaults(int $companyId): void
    {
        foreach ([
            self::SCA => 'Protocolo SCA Completo',
            self::QUICK => 'Avaliação Rápida',
            self::SENSORY => 'Avaliação Sensorial',
        ] as $preset => $name) {
            $attributes = $preset !== self::QUICK;
            static::withoutGlobalScopes()->firstOrCreate(
                ['main_company_id' => $companyId, 'preset' => $preset],
                ['name' => $name, 'eval_defects' => $attributes, 'show_defect_details' => $attributes]
                    + array_fill_keys(array_keys(self::SCORE_FIELDS), $attributes)
                    + array_fill_keys(self::TECHNICAL_FLAGS, $preset === self::SCA)
            );
        }
    }

    public function isQuick(): bool
    {
        return $this->preset === self::QUICK;
    }

    public function supportsScaForm(): bool
    {
        foreach (array_merge(array_keys(self::SCORE_FIELDS), self::TECHNICAL_FLAGS) as $flag) {
            if (!$this->$flag) {
                return false;
            }
        }

        return true;
    }

    public function isSensory(): bool
    {
        return $this->preset === self::SENSORY;
    }

    protected $fillable = [
        'main_company_id',
        'name',
        'description',
        'preset',
        
        'eval_fragrance',
        'eval_flavor',
        'eval_aftertaste',
        'eval_acidity',
        'eval_body',
        'eval_balance',
        'eval_uniformity',
        'eval_clean_cup',
        'eval_sweetness',
        'eval_overall',
        'eval_defects',

        // Sub-Atributos e Detalhes SCA (Para fidelidade total à ficha)
        'show_roast_level',      // Mostrar seleção de nível de torra
        'show_fragrance_scales', // Mostrar escalas de 'Dry' e 'Break' no Aroma
        'show_intensity_scales', // Mostrar escalas de intensidade (Low/High) para Acidez e Corpo
        'show_defect_details',   // Mostrar seletor de # xícaras x intensidade (2 ou 4)
    ];

    /**
     * Casts para garantir que o Laravel trate as flags como booleanos.
     */
    protected $casts = [
        'eval_fragrance'        => 'boolean',
        'eval_flavor'           => 'boolean',
        'eval_aftertaste'       => 'boolean',
        'eval_acidity'          => 'boolean',
        'eval_body'             => 'boolean',
        'eval_balance'          => 'boolean',
        'eval_uniformity'       => 'boolean',
        'eval_clean_cup'        => 'boolean',
        'eval_sweetness'        => 'boolean',
        'eval_overall'          => 'boolean',
        'eval_defects'          => 'boolean',
        'show_roast_level'      => 'boolean',
        'show_fragrance_scales' => 'boolean',
        'show_intensity_scales' => 'boolean',
        'show_defect_details'   => 'boolean',
    ];

    /**
     * Relacionamento: O perfil pertence a uma empresa (Multi-tenant).
     */
    public function mainCompany(): BelongsTo
    {
        return $this->belongsTo(MainCompany::class, 'main_company_id');
    }
    
    /**
     * Relacionamento: Um perfil de prova pode estar em várias sessões (mesas).
     */
    public function sessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CuppingSession::class, 'cupping_profile_id');
    }
}
