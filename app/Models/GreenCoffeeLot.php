<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class GreenCoffeeLot extends Model
{

    use HasFactory, BelongsToCompany;

    protected $fillable = [
        'main_company_id', 'user_id', 'sensory_profile_id', 'origin_id', 'origin_type',
        'reference', 'origin', 'process', 'address_row', 'address_pos',
        'quantity_bags', 'unit_weight', 'total_weight',
    ];

    /**
     * Relacionamento: Pertence a uma empresa principal (Multi-empresa).
     */
    public function mainCompany(): BelongsTo
    {
        return $this->belongsTo(MainCompany::class, 'main_company_id');
    }

    // O carregamento padrão atende às telas de estoque. As torras são solicitadas pela consulta que as exibe.
    protected $with = ['attachments', 'sensoryProfile', 'locations'];

    public function attachments(): HasMany
    {
        return $this->hasMany(LotAttachment::class, 'green_coffee_lot_id')->latest()->orderByDesc('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sensoryProfile(): BelongsTo
    {
        return $this->belongsTo(SensoryProfile::class);
    }

    public function source(): MorphTo
    {
        return $this->morphTo('origin', 'origin_type', 'origin_id');
    }

    public function roastingBatches(): HasManyThrough
    {
        return $this->hasManyThrough(
            RoastingBatch::class,
            RoastDemand::class,
            'green_coffee_lot_id',
            'roast_demand_id',
            'id',
            'id'
        );
    }

    public function locations(): HasMany
    {
        return $this->hasMany(GreenCoffeeLotLocation::class);
    }

public function roastDemands()
{
    return $this->hasMany(RoastDemand::class, 'green_coffee_lot_id');
}

public function movements() {
    return $this->hasMany(StockMovement::class);
}

}
