<?php

namespace App\Models;

use App\Enums\CompetitionStatus;
use App\Models\Concerns\BelongsToClub;
use Database\Factories\CompetitionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Campeonato: único agrupador de partidas do time (RN-K02)
class Competition extends Model
{
    /** @use HasFactory<CompetitionFactory> */
    use BelongsToClub, HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => CompetitionStatus::class,
            'sort_order' => 'integer',
        ];
    }

    public function matches(): HasMany
    {
        return $this->hasMany(FootballMatch::class);
    }
}
