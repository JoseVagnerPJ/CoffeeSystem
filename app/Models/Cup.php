<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Cup extends Model
{
    use HasFactory, BelongsToCompany;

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
    ];

    /**
     * Lógica de cálculo automático do protocolo SCA.
     * Total = (Soma dos 10 atributos positivos) - Defeitos.
     */
protected static function booted()
{
    static::saving(function ($cup) {
        if (!$cup->is_invalid) {
            $profile = $cup->item->session->profile;

            if ($profile) {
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
            
            $cup->final_score = round($positives - $cup->defects, 2);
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
