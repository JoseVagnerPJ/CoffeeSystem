<?php

namespace App\Models;

use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FarmUnit extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'name', 'total_area_ha', 'city', 'state', 'country', 'region',
        'altitude', 'latitude', 'longitude', 'varieties', 'responsible', 'contact', 'has_processing', 'notes',
    ];

    protected $casts = [
        'total_area_ha' => 'decimal:2',
        'has_processing' => 'boolean',
    ];

    public function mainCompany(): BelongsTo
    {
        return $this->belongsTo(MainCompany::class);
    }

    public function plots(): HasMany
    {
        return $this->hasMany(FarmPlot::class);
    }
}
