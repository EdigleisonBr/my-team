<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateClubProfileRequest;
use App\Rules\ClubSlug;
use App\Services\ClubProfileService;
use App\Support\CurrentClub;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

// Passo a passo do primeiro acesso (seção 6.3.2)
class OnboardingController extends Controller
{
    public function __construct(private CurrentClub $currentClub) {}

    public function show(): View|RedirectResponse
    {
        $club = $this->currentClub->get();

        if ($club->isOnboarded()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.onboarding.show', ['club' => $club, 'team' => $club->team]);
    }

    public function store(UpdateClubProfileRequest $request, ClubProfileService $profile): RedirectResponse
    {
        $club = $this->currentClub->get();

        if ($club->isOnboarded()) {
            return redirect()->route('admin.dashboard');
        }

        $profile->completeOnboarding($club, $request->validated(), $request->file('shield'));

        return redirect()->route('admin.onboarding.done');
    }

    // Passo 4: tudo pronto
    public function done(): View|RedirectResponse
    {
        $club = $this->currentClub->get();

        if (! $club->isOnboarded()) {
            return redirect()->route('admin.onboarding');
        }

        return view('admin.onboarding.done', ['club' => $club, 'team' => $club->team]);
    }

    // Checagem do endereço em tempo real (RN-S01 a S03), também usada em "Dados do time"
    public function slug(Request $request): JsonResponse
    {
        $slug = ClubSlug::normalize($request->query('slug'));
        $validator = Validator::make(['slug' => $slug], ['slug' => ['required', new ClubSlug($this->currentClub->id())]]);

        return response()->json([
            'slug' => $slug,
            'available' => $validator->passes(),
            'message' => $validator->passes() ? 'Disponível' : $validator->errors()->first('slug'),
        ]);
    }
}
