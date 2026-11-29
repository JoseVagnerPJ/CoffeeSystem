<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FarmPlot extends Model
{
    protected $fillable = ['name', 'productive_area_ha', 'has_unproductive_area', 'unproductive_area_ha', 'variety', 'planting_year'];

    protected $casts = [
        'productive_area_ha' => 'decimal:2',
        'has_unproductive_area' => 'boolean',
        'unproductive_area_ha' => 'decimal:2',
        'planting_year' => 'integer',
    ];

    public function farm(): BelongsTo
    {
        return $this->belongsTo(FarmUnit::class, 'farm_unit_id');
    }
}
