<?php

namespace App\Models;

use App\Support\OperationalTime;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class CupEvaluationRevision extends Model
{
    public $timestamps = false;

    protected $fillable = ['previous_scores', 'current_scores', 'previous_at', 'edited_at'];
    protected $casts = [
        'previous_scores' => 'array',
        'current_scores' => 'array',
        'previous_at' => 'datetime',
        'edited_at' => 'datetime',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return OperationalTime::local($date)->toIso8601String();
    }
}
