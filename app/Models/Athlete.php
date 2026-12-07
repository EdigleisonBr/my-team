<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClub;
use App\Services\ClubStatsService;
use Carbon\CarbonInterface;
use Database\Factories\AthleteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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

    // A artilharia e a página pública guardam o apelido em cache: trocar o apelido limpa o cache dos campeonatos do time
    protected static function booted(): void
    {
        static::updated(function (self $athlete) {
            if ($athlete->wasChanged('nickname')) {
                Competition::withoutGlobalScopes()->where('club_id', $athlete->club_id)->pluck('id')
                    ->each(fn (int $competitionId) => ClubStatsService::forget($athlete->club_id, $competitionId));
            }
        });
    }

    // RN-E04: ativos que fazem aniversário no mês, em ordem de dia (a página pública informa o time explicitamente)
    public static function birthdaysInMonth(CarbonInterface $date, ?int $clubId = null): Collection
    {
        return static::query()
            ->when($clubId, fn (Builder $query) => $query->where('club_id', $clubId))
            ->active()
            ->whereNotNull('birth_date')
            ->get()
            ->filter(fn (self $athlete) => $athlete->birth_date->month === $date->month)
            ->sortBy(fn (self $athlete) => [$athlete->birth_date->day, mb_strtolower($athlete->nickname)])
            ->values();
    }

    public function hasBirthdayOn(CarbonInterface $date): bool
    {
        return $this->birth_date !== null
            && $this->birth_date->month === $date->month
            && $this->birth_date->day === $date->day;
    }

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

    // RN-A03: apelido já usado por outro atleta ativo do time (sem diferenciar maiúsculas)
    public static function nicknameTaken(string $nickname, ?int $ignoreId = null): bool
    {
        return static::query()
            ->active()
            ->whereRaw('LOWER(nickname) = ?', [mb_strtolower(trim($nickname))])
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    // RN-A06: com gols marcados ou sofridos lançados, o atleta só pode ser inativado
    public function hasGoalRecords(): bool
    {
        return $this->goals()->exists() || $this->concededGoals()->exists();
    }

    // Duas primeiras letras do apelido para o avatar da lista
    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->nickname, 0, 2));
    }

    // Valores para preencher o formulário de edição no painel lateral
    public function formData(): array
    {
        return [
            'id' => $this->id,
            'nickname' => $this->nickname,
            'full_name' => $this->full_name,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'phone' => $this->phone,
            'instagram' => $this->instagram,
            'is_goalkeeper' => $this->is_goalkeeper,
            'is_active' => $this->is_active,
        ];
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
