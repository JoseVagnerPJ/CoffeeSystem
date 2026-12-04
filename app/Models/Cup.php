<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Cup extends Model
{
    use HasFactory, BelongsToCompany;

    public const SCA_FIELDS = [
        'fragrance_aroma', 'flavor', 'aftertaste', 'acidity', 'body', 'balance', 'uniformity',
        'clean_cup', 'sweetness', 'overall', 'roast_level', 'fragrance_dry', 'fragrance_break',
        'acidity_intensity', 'body_level', 'defect_cups', 'defect_intensity',
    ];

    public const REPORT_SCORE_SQL = 'CASE WHEN c.quick_score IS NOT NULL OR c.beverage_classification IS NOT NULL THEN c.quick_score ELSE c.final_score END';

    protected $fillable = [
        'main_company_id',
        'cupping_item_id', 
        'user_id', 
        
        // Dados de Visitante
        'cupping_visitor_id',
        'visitor_name',
        'visitor_cpf',

        // Atributos SCA (Notas 0 a 10)
        'fragrance_aroma', 
        'flavor', 
        'aftertaste', 
        'acidity', 
        'body', 
        'balance', 
        'uniformity', 
        'clean_cup', 
        'sweetness', 
        'overall',

        // Intensidades e Sub-atributos (Réguas da ficha)
        'roast_level',
        'fragrance_dry',
        'fragrance_break',
        'acidity_intensity',
        'body_level',

        // Defeitos
        'defect_cups',
        'defect_intensity',
        'defects',
        'captured_sca_fields',
        'sensory_descriptors',
        'quick_score',
        'beverage_classification',
        'affected_cups',
        'prepared_cups',
        'all_cups_affected',

        // Totais e Status
        'final_score', 
        'is_invalid', 
        'invalid_reason', 
        'observations'
    ];

    /**
     * Garantia de precisão numérica.
     */
    protected $casts = [
        'quick_score'     => 'float',
        'affected_cups'   => 'integer',
        'prepared_cups'   => 'integer',
        'all_cups_affected' => 'boolean',
        'fragrance_aroma' => 'float',
        'flavor'          => 'float',
        'aftertaste'       => 'float',
        'acidity'          => 'float',
        'body'             => 'float',
        'balance'          => 'float',
        'uniformity'       => 'float',
        'clean_cup'        => 'float',
        'sweetness'        => 'float',
        'overall'          => 'float',
        'defects'          => 'float',
        'final_score'      => 'float',
        'body_level'        => 'float',
        'acidity_intensity' => 'float', 
        'fragrance_dry'     => 'float', 
        'fragrance_break'   => 'float', 
        'is_invalid'       => 'boolean',
        'roast_level'      => 'integer',
        'defect_cups'      => 'integer',
        'defect_intensity' => 'integer',
        'captured_sca_fields' => 'array',
        'sensory_descriptors' => 'array',
    ];

    public static function capturedScaFields(array $submission): array
    {
        $fields = array_merge(array_values(CuppingProfile::SCORE_FIELDS), [
            'roast_level', 'fragrance_dry', 'fragrance_break', 'acidity_intensity', 'body_level',
        ]);
        $inputs = array_combine($fields, $fields) + [
            'defect_cups' => 'defects_cups',
            'defect_intensity' => 'defects_intensity',
        ];

        return array_keys(array_filter($inputs, static fn ($input) => isset($submission[$input])));
    }

    public function hasCompleteSca(): bool
    {
        return !$this->is_invalid && $this->sensory_descriptors === null
            && !array_diff(self::SCA_FIELDS, $this->captured_sca_fields ?? []);
    }

    public function canExportSca(CuppingProfile $profile): bool
    {
        return !$this->is_invalid && !$profile->isSensory()
            && ((!$profile->isQuick() && $profile->supportsScaForm()) || $this->hasCompleteSca());
    }

    public function getScaScoreAttribute(): ?float
    {
        return $this->hasCompleteSca() ? $this->final_score : null;
    }

    public function getSensoryScoreAttribute(): ?float
    {
        return !$this->is_invalid && $this->sensory_descriptors !== null ? $this->final_score : null;
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CupEvaluationRevision::class)->latest('id');
    }

    public function scoreSnapshot(): array
    {
        return [
            'score' => $this->report_score,
            'sca_score' => $this->sca_score,
            'sensory_score' => $this->sensory_score,
            'classification' => $this->beverage_classification,
            'affected_cups' => $this->affected_cups,
            'prepared_cups' => $this->prepared_cups,
            'all_cups_affected' => $this->all_cups_affected,
        ];
    }

    public function getReportScoreAttribute(): ?float
    {
        if ($this->is_invalid) {
            return null;
        }

        return $this->quick_score !== null || $this->beverage_classification !== null
            ? $this->quick_score : $this->final_score;
    }

    public function getClassificationSummaryAttribute(): ?string
    {
        $classification = $this->beverage_classification === 'Dura' ? 'Bebida Dura' : $this->beverage_classification;
        if (!$classification) {
            return null;
        }
        if ($this->affected_cups === null) {
            return $classification;
        }

        return $this->prepared_cups === null
            ? __(':count xícaras · :classification', ['count' => $this->affected_cups, 'classification' => $classification])
            : __(':count de :total xícaras · :classification', ['count' => $this->affected_cups, 'total' => $this->prepared_cups, 'classification' => $classification]);
    }

    public function scopeForVisitor(Builder $query, CuppingVisitor $visitor): Builder
    {
        return $query->whereNull('user_id')->where(function ($reviews) use ($visitor) {
            $reviews->where('cupping_visitor_id', $visitor->id)->orWhere(function ($legacy) use ($visitor) {
                $legacy->whereNull('cupping_visitor_id')->where('visitor_cpf', $visitor->cpf);
            });
        });
    }

    /**
     * Lógica de cálculo automático do protocolo SCA.
     * Total = (Soma dos 10 atributos positivos) - Defeitos.
     */
protected static function booted()
{
    static::saving(function ($cup) {
        if (!$cup->is_invalid) {
            $profile = $cup->item->session->profile;

            if ($profile?->isQuick() && !$cup->hasCompleteSca() && $cup->sensory_descriptors === null) {
                $cup->final_score = 0;
                $cup->defects = 0;
                return;
            }

            if ($profile && !$profile->isQuick()) {
                // Atributos desativados recebem nota máxima para manter a escala de 100 pontos.
                foreach (CuppingProfile::SCORE_FIELDS as $profileKey => $cupKey) {
                    if (!$profile->$profileKey) {
                        $cup->$cupKey = 10.0;
                    }
                }
            }

            $cup->defects = (float)($cup->defect_cups * $cup->defect_intensity);

            $positives = (float)$cup->fragrance_aroma + (float)$cup->flavor + 
                         (float)$cup->aftertaste + (float)$cup->acidity + 
                         (float)$cup->body + (float)$cup->balance + 
                         (float)$cup->uniformity + (float)$cup->clean_cup + 
                         (float)$cup->sweetness + (float)$cup->overall;
            
            $score = round($positives - $cup->defects, 2);
            $usesCompleteSca = $profile?->preset === CuppingProfile::SCA
                || (($profile?->isQuick() || $profile?->supportsScaForm()) && $cup->hasCompleteSca());
            $cup->final_score = $usesCompleteSca ? max(CuppingProfile::MIN_SCA_SCORE, $score) : $score;
        } else {
            $cup->final_score = 0;
        }
    });
}

    public function mainCompany(): BelongsTo
    {
        return $this->belongsTo(MainCompany::class, 'main_company_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(CuppingItem::class, 'cupping_item_id');
    }

    /**
     * Provador (Nullable para permitir visitantes via QR-Code)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Notas Sensoriais (Tags)
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'cup_tag')
                    ->withPivot('main_company_id');
    }

    
}
