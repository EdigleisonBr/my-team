<?php

namespace App\Models;

use App\Enums\MatchStatus;
use App\Enums\Venue;
use App\Models\Concerns\BelongsToClub;
use Database\Factories\FootballMatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Partida do time cliente ("Match" é palavra reservada no PHP 8)
class FootballMatch extends Model
{
    /** @use HasFactory<FootballMatchFactory> */
    use BelongsToClub, HasFactory;

    protected $table = 'matches';

    protected $fillable = [
        'competition_id',
        'opponent_team_id',
        'played_on',
        'kickoff_at',
        'venue',
        'status',
        'goals_for',
        'goals_against',
    ];

    protected function casts(): array
    {
        return [
            'played_on' => 'date',
            'venue' => Venue::class,
            'status' => MatchStatus::class,
            'goals_for' => 'integer',
            'goals_against' => 'integer',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function opponent(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'opponent_team_id');
    }

    public function goals(): HasMany
    {
        return $this->hasMany(MatchGoal::class, 'match_id');
    }

    public function concededGoals(): HasMany
    {
        return $this->hasMany(MatchConcededGoal::class, 'match_id');
    }
}
