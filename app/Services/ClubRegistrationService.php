<?php

namespace App\Services;

use App\Models\Club;
use App\Models\Team;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ClubRegistrationService
{
    public function __construct(private InvitationService $invitations) {}

    /**
     * Cria o time no catálogo, o cliente e o administrador, e gera o convite (RN-C01, RN-C02).
     *
     * @param  array{team_name: string, reference: ?string, responsible_name: string, phone: string, email: ?string, active_until: string}  $data
     */
    public function register(array $data): Club
    {
        $club = DB::transaction(function () use ($data) {
            // Se o time já existe no catálogo como adversário, ele passa a ser o time do cliente
            $team = Team::findByIdentity($data['team_name'], $data['reference'] ?? null)
                ?? Team::create(['name' => $data['team_name'], 'reference' => $data['reference'] ?? null]);

            $club = new Club([
                'responsible_name' => $data['responsible_name'],
                'responsible_phone' => PhoneNumber::display($data['phone']),
            ]);
            $club->team()->associate($team);
            $club->slug = Club::generateSlug($team->name);
            $club->active_until = Carbon::parse($data['active_until']);
            $club->save();

            $this->createAdmin($club, $data['responsible_name'], $data['phone'], $data['email'] ?? null);

            return $club;
        });

        // O link (e o e-mail, se houver) sai depois da transação, com tudo gravado
        $this->invitations->send($club->users()->sole());

        return $club;
    }

    // Outro administrador para o mesmo time (também recebe convite)
    public function addAdmin(Club $club, string $name, string $phone, ?string $email = null): User
    {
        $user = $this->createAdmin($club, $name, $phone, $email);
        $this->invitations->send($user);

        return $user;
    }

    private function createAdmin(Club $club, string $name, string $phone, ?string $email): User
    {
        $user = new User(['name' => $name, 'phone' => $phone, 'email' => $email ? mb_strtolower($email) : null]);
        $user->club()->associate($club);
        $user->save();

        return $user;
    }
}
