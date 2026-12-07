<?php

namespace App\Services;

use App\Models\Club;
use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

// Catálogo compartilhado de times: busca, parecidos, cadastro rápido e regras de edição (RN-T03 a T06)
class TeamCatalogService
{
    public function __construct(private ShieldUploader $shields) {}

    // RN-T04: busca pelo nome normalizado e por nome + referência ("juventude ipiranga")
    public function search(string $query, ?Club $exceptClub = null, int $limit = 10): Collection
    {
        $name = TeamNameNormalizer::normalizeName($query);

        // Cada palavra digitada precisa aparecer no nome ou na referência ("juventude ipiranga" → Juventude · Bairro Ipiranga)
        $words = collect(preg_split('/\s+/', $query))
            ->map(fn (string $word) => TeamNameNormalizer::normalizeName($word))
            ->filter()
            ->unique();

        if ($name === '' && $words->isEmpty()) {
            return new Collection;
        }

        return $this->applySearch(Team::query(), $query)
            ->when($exceptClub, fn ($builder) => $builder->whereKeyNot($exceptClub->team_id))
            ->orderByRaw('CASE WHEN normalized_name = ? THEN 0 ELSE 1 END', [$name])
            ->orderBy('name')
            ->orderBy('reference')
            ->limit($limit)
            ->get();
    }

    // Filtro da busca (nome normalizado, ou todas as palavras em nome + referência), também usado no catálogo da plataforma
    public function applySearch(Builder $builder, string $query): Builder
    {
        $name = TeamNameNormalizer::normalizeName($query);
        $words = collect(preg_split('/\s+/', $query))
            ->map(fn (string $word) => TeamNameNormalizer::normalizeName($word))
            ->filter()
            ->unique();
        $nameAndReference = $this->concat('normalized_name', 'normalized_reference');

        return $builder
            ->where(function ($builder) use ($name, $words, $nameAndReference) {
                if ($name !== '') {
                    $builder->where('normalized_name', 'like', "%{$name}%");
                }
                if ($words->isNotEmpty()) {
                    $builder->orWhere(function ($all) use ($words, $nameAndReference) {
                        $words->each(fn (string $word) => $all->whereRaw("{$nameAndReference} like ?", ["%{$word}%"]));
                    });
                }
            });
    }

    // RN-T04: parecidos = mesmo nome normalizado, um nome contido no outro ou os 4 primeiros caracteres iguais
    public function similar(string $name, ?Club $exceptClub = null, int $limit = 6): Collection
    {
        $normalized = TeamNameNormalizer::normalizeName($name);

        if (mb_strlen($normalized) < 3) {
            return new Collection;
        }

        return Team::query()
            ->where(function ($builder) use ($normalized) {
                $builder->where('normalized_name', 'like', "%{$normalized}%")
                    ->orWhereRaw('(LENGTH(normalized_name) >= 3 AND INSTR(?, normalized_name) > 0)', [$normalized])
                    ->orWhereRaw('SUBSTR(normalized_name, 1, 4) = ?', [mb_substr($normalized, 0, 4)]);
            })
            ->when($exceptClub, fn ($builder) => $builder->whereKeyNot($exceptClub->team_id))
            ->orderByRaw('CASE WHEN normalized_name = ? THEN 0 ELSE 1 END', [$normalized])
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    // Já existe outro time com o mesmo nome normalizado? Então a referência é obrigatória
    public function sameNameExists(string $name, ?int $ignoreId = null): bool
    {
        return $this->sameNameReferences($name, $ignoreId)->isNotEmpty();
    }

    // RN-T03 em tempo real: com outro time de mesmo nome, a referência passa a ser obrigatória e não pode repetir
    public function identityProblem(string $name, ?string $reference, ?int $ignoreId = null): ?string
    {
        $sameName = $this->sameNameReferences($name, $ignoreId);

        if ($sameName->isEmpty()) {
            return null;
        }

        $normalizedReference = TeamNameNormalizer::normalizeReference($reference);

        if ($normalizedReference === '') {
            return 'Já existe time com esse nome. Informe uma referência para diferenciar.';
        }

        return $sameName->contains($normalizedReference)
            ? 'Essa referência já está em uso por um time com o mesmo nome.'
            : null;
    }

    // Cadastro rápido de adversário (entra como criado pelo time) ou cadastro pela plataforma (sem clube, com cores)
    public function create(?Club $club, array $data, ?UploadedFile $shield = null): Team
    {
        $path = $shield ? $this->shields->store($shield) : null;

        try {
            $team = new Team(['name' => $data['name'], 'reference' => $data['reference'] ?? null]);
            $team->fill(array_intersect_key($data, array_flip(['primary_color', 'secondary_color', 'tertiary_color'])));
            $team->shield_path = $path;
            $team->created_by_club_id = $club?->id;
            $team->save();
        } catch (Throwable $exception) {
            $this->shields->delete($path);
            throw $exception;
        }

        return $team;
    }

    // Edição pelo time (nome, referência e escudo) ou pela plataforma (também as cores, quando informadas)
    public function update(Team $team, array $data, ?UploadedFile $shield = null): void
    {
        $oldShield = $team->shield_path;
        $newShield = $shield ? $this->shields->store($shield) : null;

        try {
            $team->fill(['name' => $data['name'], 'reference' => $data['reference'] ?? null]);
            $team->fill(array_intersect_key($data, array_flip(['primary_color', 'secondary_color', 'tertiary_color'])));

            if ($newShield !== null) {
                $team->shield_path = $newShield;
            } elseif (! empty($data['remove_shield'])) {
                $team->shield_path = null;
            }

            $team->save();
        } catch (Throwable $exception) {
            $this->shields->delete($newShield);
            throw $exception;
        }

        if ($oldShield !== $team->shield_path) {
            $this->shields->delete($oldShield);
        }
    }

    // RN-T05: o time que criou edita enquanto nenhum outro cliente tiver partida contra o adversário
    public function canEdit(Team $team, Club $club): bool
    {
        if ($team->created_by_club_id !== $club->id || $team->club()->exists()) {
            return false;
        }

        return ! FootballMatch::withoutGlobalScopes()
            ->where('opponent_team_id', $team->id)
            ->where('club_id', '!=', $club->id)
            ->exists();
    }

    // Mesma regra do canEdit para uma lista inteira, com poucas consultas
    public function editableIds(Collection $teams, Club $club): array
    {
        $ownIds = $teams->where('created_by_club_id', $club->id)->modelKeys();

        if ($ownIds === []) {
            return [];
        }

        $locked = FootballMatch::withoutGlobalScopes()
            ->whereIn('opponent_team_id', $ownIds)
            ->where('club_id', '!=', $club->id)
            ->distinct()
            ->pluck('opponent_team_id')
            ->merge(Club::whereIn('team_id', $ownIds)->pluck('team_id'))
            ->all();

        return array_values(array_diff($ownIds, $locked));
    }

    private function sameNameReferences(string $name, ?int $ignoreId): \Illuminate\Support\Collection
    {
        return Team::query()
            ->where('normalized_name', TeamNameNormalizer::normalizeName($name))
            ->when($ignoreId, fn ($builder) => $builder->whereKeyNot($ignoreId))
            ->pluck('normalized_reference');
    }

    // CONCAT no MySQL; "||" no SQLite dos testes
    private function concat(string $first, string $second): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "({$first} || {$second})"
            : "CONCAT({$first}, {$second})";
    }
}
