<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateClubProfileRequest;
use App\Services\ClubProfileService;
use App\Support\CurrentClub;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Dados do time: mesmos campos dos passos 1 a 3 do primeiro acesso (seção 6.3.10)
class ClubSettingsController extends Controller
{
    public function __construct(private CurrentClub $currentClub) {}

    public function edit(): View
    {
        $club = $this->currentClub->get();

        return view('admin.club.edit', ['club' => $club, 'team' => $club->team]);
    }

    public function update(UpdateClubProfileRequest $request, ClubProfileService $profile): RedirectResponse
    {
        $profile->update($this->currentClub->get(), $request->validated(), $request->file('shield'));

        return redirect()->route('admin.club.edit')->with('success', 'Dados do time salvos.');
    }
}
