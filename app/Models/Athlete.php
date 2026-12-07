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
