<?php

namespace App\Models;

use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Models\Concerns\BelongsToClub;
use Database\Factories\CompetitionFactory;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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

    public function isOngoing(): bool
    {
        return $this->status === CompetitionStatus::Ongoing;
    }

    /**
     * Campeonatos da página pública, em uma consulta, com as datas usadas para escolher o padrão (RN-K04).
     *
     * @return EloquentCollection<int, self>
     */
    public static function forPublicPage(int $clubId): EloquentCollection
    {
        $counted = [MatchStatus::Played->value, MatchStatus::Walkover->value];

        return static::withoutGlobalScopes()
            ->where('club_id', $clubId)
            ->withMax(['matches as last_played_on' => fn ($query) => $query->whereIn('status', $counted)], 'played_on')
            ->withMin(['matches as next_scheduled_on' => fn ($query) => $query
                ->where('status', MatchStatus::Scheduled->value)
                ->whereDate('played_on', '>=', today())], 'played_on')
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [CompetitionStatus::Ongoing->value])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    }

    // RN-K04: o da partida realizada mais recente; sem realizadas, o da agendada mais próxima; sem partidas, o criado por último
    public static function publicDefault(EloquentCollection $competitions): ?self
    {
        return $competitions->whereNotNull('last_played_on')->sortByDesc('last_played_on')->first()
            ?? $competitions->whereNotNull('next_scheduled_on')->sortBy('next_scheduled_on')->first()
            ?? $competitions->sortByDesc('id')->first();
    }

    // RN-K01: nome já usado por outro campeonato do time (sem diferenciar maiúsculas)
    public static function nameTaken(string $name, ?int $ignoreId = null): bool
    {
        return static::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($name))])
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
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
