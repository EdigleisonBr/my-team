<?php

namespace App\Services;

use App\Enums\CompetitionStatus;
use App\Models\Club;
use App\Models\Competition;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class ClubProfileService
{
    public function __construct(private ShieldUploader $shields) {}

    // Grava os dados do time, do responsável e o endereço público
    public function update(Club $club, array $data, ?UploadedFile $shield = null): void
    {
        $this->save($club, $data, $shield);
    }

    // Conclui o passo a passo: grava onboarded_at e cria "Amistosos {ano}" (seção 6.3.2)
    public function completeOnboarding(Club $club, array $data, ?UploadedFile $shield = null): void
    {
        $this->save($club, $data, $shield, function () use ($club) {
            $name = 'Amistosos '.now()->year;

            Competition::withoutGlobalScopes()->firstOrCreate(
                ['club_id' => $club->id, 'name' => $name],
                ['slug' => Competition::generateSlug($name, $club->id), 'status' => CompetitionStatus::Ongoing],
            );

            $club->forceFill(['onboarded_at' => now()]);
        });
    }

    private function save(Club $club, array $data, ?UploadedFile $shield, ?callable $extra = null): void
    {
        $team = $club->team;
        $oldShield = $team->shield_path;

        // O escudo é processado antes de gravar qualquer dado: imagem ilegível não salva nada
        $newShield = $shield ? $this->shields->store($shield) : null;

        try {
            DB::transaction(function () use ($club, $team, $data, $newShield, $extra) {
                $team->fill([
                    'name' => $data['name'],
                    'reference' => $data['reference'] ?? null,
                    'primary_color' => $data['primary_color'] ?? null,
                    'secondary_color' => $data['secondary_color'] ?? null,
                    'tertiary_color' => $data['tertiary_color'] ?? null,
                ]);

                if ($newShield !== null) {
                    $team->shield_path = $newShield;
                } elseif (! empty($data['remove_shield'])) {
                    $team->shield_path = null;
                }

                $team->save();

                $club->fill([
                    'responsible_name' => $data['responsible_name'],
                    'responsible_phone' => $data['responsible_phone'] ?? null,
                ]);
                $club->slug = $data['slug'];

                if ($extra) {
                    $extra();
                }

                $club->save();
            });
        } catch (Throwable $exception) {
            $this->shields->delete($newShield); // não deixa arquivo órfão se o banco falhar
            throw $exception;
        }

        // Só depois de gravado, o escudo antigo é apagado
        if ($team->shield_path !== $oldShield) {
            $this->shields->delete($oldShield);
        }
    }
}
