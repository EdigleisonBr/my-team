<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClub;
use Database\Factories\AthleteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Jogador do elenco de um time cliente (RN-A01)
class Athlete extends Model
{
    /** @use HasFactory<AthleteFactory> */
    use BelongsToClub, HasFactory;

    protected $fillable = [
        'nickname',
        'full_name',
        'birth_date',
        'phone',
        'instagram',
        'is_goalkeeper',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_goalkeeper' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(MatchGoal::class);
    }

    public function concededGoals(): HasMany
    {
        return $this->hasMany(MatchConcededGoal::class);
    }
}
