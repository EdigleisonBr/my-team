<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use App\Services\TeamCatalogService;
use App\Support\CurrentClub;

// Quem edita um time do catálogo (RN-T05); exclusão por clientes não existe (RN-T06)
class TeamPolicy
{
    public function __construct(private CurrentClub $currentClub, private TeamCatalogService $catalog) {}

    public function update(User $user, Team $team): bool
    {
        if ($user->is_platform_admin) {
            return true;
        }

        $club = $this->currentClub->get();

        return $club !== null && $this->catalog->canEdit($team, $club);
    }

    public function delete(User $user, Team $team): bool
    {
        return $user->is_platform_admin && ! $team->matchesAsOpponent()->exists() && ! $team->club()->exists();
    }
}
