<?php

namespace App\Models\Concerns;

use App\Models\Club;
use App\Support\CurrentClub;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Isola os registros por time cliente nas rotas /admin (seção 8.4)
trait BelongsToClub
{
    public static function bootBelongsToClub(): void
    {
        // Com um time na requisição, toda consulta fica restrita a ele (outro time resulta em 404)
        static::addGlobalScope('club', function (Builder $query) {
            $clubId = app(CurrentClub::class)->id();

            if ($clubId !== null) {
                $query->where($query->qualifyColumn('club_id'), $clubId);
            }
        });

        // Preenche o club_id automaticamente ao criar
        static::creating(function ($model) {
            if (empty($model->club_id)) {
                $model->club_id = app(CurrentClub::class)->id();
            }
        });
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }
}
