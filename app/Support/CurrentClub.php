<?php

namespace App\Support;

use App\Models\Club;

// Time cliente da requisição atual nas rotas /admin (definido pelo EnsureClubIsActive)
class CurrentClub
{
    private ?Club $club = null;

    public function set(?Club $club): void
    {
        $this->club = $club;
    }

    public function get(): ?Club
    {
        return $this->club;
    }

    public function id(): ?int
    {
        return $this->club?->id;
    }
}
