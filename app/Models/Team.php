<?php

namespace App\Models;

use App\Services\ClubStatsService;
use App\Services\TeamNameNormalizer;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

// Time do catálogo compartilhado: clientes e adversários (RN-T01)
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'reference',
        'shield_path',
        'primary_color',
        'secondary_color',
        'tertiary_color',
    ];

    // A página pública guarda nome, referência, escudo e cores dos adversários em cache:
    // editar um adversário limpa o cache dos campeonatos em que ele jogou
    protected static function booted(): void
    {
        static::updated(function (self $team) {
            FootballMatch::withoutGlobalScopes()
                ->where('opponent_team_id', $team->id)
                ->distinct()
                ->get(['club_id', 'competition_id'])
                ->each(fn (FootballMatch $match) => ClubStatsService::forget($match->club_id, $match->competition_id));
        });
    }

    // Nome e referência mantêm as colunas normalizadas em dia (RN-T03)
    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value) => [
            'name' => trim($value),
            'normalized_name' => TeamNameNormalizer::normalizeName($value),
        ]);
    }

    protected function reference(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => [
            'reference' => filled($value) ? trim($value) : null,
            'normalized_reference' => TeamNameNormalizer::normalizeReference($value),
        ]);
    }

    // Busca pelo par único (nome normalizado, referência normalizada)
    public static function findByIdentity(string $name, ?string $reference): ?self
    {
        return static::query()
            ->where('normalized_name', TeamNameNormalizer::normalizeName($name))
            ->where('normalized_reference', TeamNameNormalizer::normalizeReference($reference))
            ->first();
    }

    public function shieldUrl(): ?string
    {
        return $this->shield_path ? asset(config('meutime.shield.directory').'/'.$this->shield_path) : null;
    }

    // Dados públicos do catálogo para as respostas JSON (busca, parecidos e cadastro rápido)
    public function toCatalogArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'reference' => $this->reference,
            'shield_url' => $this->shieldUrl(),
            'colors' => [$this->primary_color, $this->secondary_color, $this->tertiary_color],
        ];
    }

    // Time cliente dono deste registro, se houver
    public function club(): HasOne
    {
        return $this->hasOne(Club::class);
    }

    public function createdByClub(): BelongsTo
    {
        return $this->belongsTo(Club::class, 'created_by_club_id');
    }

    // Partidas em que este time foi o adversário
    public function matchesAsOpponent(): HasMany
    {
        return $this->hasMany(FootballMatch::class, 'opponent_team_id');
    }
}
