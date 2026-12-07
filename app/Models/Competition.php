<?php

namespace App\Models;

use App\Enums\CompetitionStatus;
use App\Models\Concerns\BelongsToClub;
use Database\Factories\CompetitionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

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

    // RN-S04: slug a partir do nome, único dentro do time
    public static function generateSlug(string $name, int $clubId, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($name), 85, '') ?: 'campeonato';
        $slug = $base;
        $suffix = 2;

        while (static::withoutGlobalScopes()
            ->where('club_id', $clubId)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
