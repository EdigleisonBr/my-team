<?php

use App\Http\Controllers\Admin\AthleteController;
use App\Http\Controllers\Admin\ClubSettingsController;
use App\Http\Controllers\Admin\CompetitionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MatchController;
use App\Http\Controllers\Admin\MatchGoalController;
use App\Http\Controllers\Admin\MatchInstagramController;
use App\Http\Controllers\Admin\OnboardingController;
use App\Http\Controllers\Admin\OpponentController;
use App\Http\Controllers\Admin\TeamCatalogController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Platform\ClubController;
use App\Http\Controllers\Platform\TeamController;
use App\Http\Controllers\Public\ClubPageController;
use App\Http\Controllers\Public\HomeController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Página inicial da plataforma (completa na etapa E9)
Route::get('/', HomeController::class)->name('home');

// Convite: definir a senha pelo link assinado (RN-C02)
Route::middleware(['guest', 'signed'])->group(function () {
    Route::get('/invite/{user}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('/invite/{user}', [InvitationController::class, 'store'])->name('invitation.store');
});

// Área do administrador do time
Route::middleware(['auth', 'club.active', 'club.onboarded'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Primeiro acesso (RN-C03)
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('/onboarding/done', [OnboardingController::class, 'done'])->name('onboarding.done');
    Route::get('/onboarding/slug', [OnboardingController::class, 'slug'])->name('onboarding.slug');

    // Alterar senha
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    // Dados do time
    Route::get('/club', [ClubSettingsController::class, 'edit'])->name('club.edit');
    Route::put('/club', [ClubSettingsController::class, 'update'])->name('club.update');

    // Atletas: criar e editar acontecem no painel lateral da própria lista
    Route::resource('athletes', AthleteController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::put('athletes/{athlete}/status', [AthleteController::class, 'toggleStatus'])->name('athletes.status');

    // Campeonatos: criar e renomear acontecem em modal na própria lista
    Route::resource('competitions', CompetitionController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::put('competitions/{competition}/status', [CompetitionController::class, 'toggleStatus'])->name('competitions.status');

    // Partidas
    Route::resource('matches', MatchController::class)->except('show');
    Route::get('matches/{match}/goals', [MatchGoalController::class, 'edit'])->name('matches.goals.edit');
    Route::put('matches/{match}/goals', [MatchGoalController::class, 'update'])->name('matches.goals.update');
    Route::get('matches/{match}/instagram', MatchInstagramController::class)->name('matches.instagram');

    // Adversários e catálogo compartilhado (RN-T03 a T06)
    Route::get('opponents', [OpponentController::class, 'index'])->name('opponents.index');
    Route::put('opponents/{team}', [OpponentController::class, 'update'])->name('opponents.update');
    Route::get('teams/search', [TeamCatalogController::class, 'search'])->name('teams.search');
    Route::get('teams/check', [TeamCatalogController::class, 'check'])->name('teams.check');
    Route::post('teams', [TeamCatalogController::class, 'store'])->middleware('throttle:30,1')->name('teams.store');
});

// Área do administrador da plataforma
Route::middleware(['auth', 'platform.admin'])->prefix('platform')->name('platform.')->group(function () {
    Route::redirect('/', '/platform/clubs')->name('dashboard');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    Route::resource('clubs', ClubController::class)->except(['show', 'destroy']);
    Route::put('clubs/{club}/suspend', [ClubController::class, 'suspend'])->name('clubs.suspend');
    Route::put('clubs/{club}/reactivate', [ClubController::class, 'reactivate'])->name('clubs.reactivate');
    Route::post('clubs/{club}/invite', [ClubController::class, 'invite'])->middleware('throttle:invitations')->name('clubs.invite');
    Route::post('clubs/{club}/admins', [ClubController::class, 'storeAdmin'])->middleware('throttle:invitations')->name('clubs.admins.store');
    Route::delete('clubs/{club}/admins/{user}', [ClubController::class, 'destroyAdmin'])->name('clubs.admins.destroy');

    // Catálogo de times: cadastrar e editar qualquer time, excluir sem partidas e mesclar duplicados (RN-T05 a T07)
    Route::get('teams/check', [TeamController::class, 'check'])->name('teams.check');
    Route::resource('teams', TeamController::class)->except('show');
    Route::get('teams/{team}/merge', [TeamController::class, 'merge'])->name('teams.merge');
    Route::post('teams/{team}/merge', [TeamController::class, 'mergeStore'])->name('teams.merge.store');
});

// Página pública do time: registrada por último, com restrição de slug, para não capturar as outras rotas.
// Sem sessão nem cookies: a página não tem formulários e assim cabe em até 5 consultas (seção 8.7)
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class, AddQueuedCookiesToResponse::class, EncryptCookies::class])
    ->where(['club' => '[a-z0-9]+(?:-[a-z0-9]+)*', 'competition' => '[a-z0-9]+(?:-[a-z0-9]+)*'])
    ->group(function () {
        Route::get('/{club}', ClubPageController::class)->name('club.show');
        Route::get('/{club}/{competition}', ClubPageController::class)->name('club.competition');
    });
