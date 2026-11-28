<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RoastingBatch extends Model
{
    use HasFactory, BelongsToCompany;

    protected $guarded = []; 

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'is_special_tour' => 'boolean',
    ];

    /**
     * Relacionamento: Pertence a uma empresa principal (Multi-empresa).
     */
    public function mainCompany()
    {
        return $this->belongsTo(MainCompany::class, 'main_company_id');
    }

    public function demand() {
        return $this->belongsTo(RoastDemand::class, 'roast_demand_id');
    }

    public function mestre() {
        return $this->belongsTo(User::class, 'mestre_user_id');
    }

    /**
     * ATENÇÃO: Esta é a relação que está faltando!
     * Ela busca a máquina através da demanda.
     */
    public function machine()
    {
        return $this->hasOneThrough(
            Machine::class,
            RoastDemand::class,
            'id',
            'id',
            'roast_demand_id',
            'machine_id'
        );
    }
}