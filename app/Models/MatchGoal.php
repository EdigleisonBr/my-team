<?php

namespace App\Models;

use App\Enums\GoalType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Gol marcado pelo time cliente: de atleta, gol contra ou convidado (RN-G01)
class MatchGoal extends Model
{
    protected $fillable = [
        'type',
        'athlete_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'type' => GoalType::class,
            'quantity' => 'integer',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(FootballMatch::class, 'match_id');
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }
}
