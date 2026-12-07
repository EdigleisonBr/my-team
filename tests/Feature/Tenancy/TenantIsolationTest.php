<?php

namespace Tests\Feature\Tenancy;

use App\Models\Athlete;
use App\Models\Club;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\User;
use App\Support\CurrentClub;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Club $clubA;

    private Club $clubB;

    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();

        // Rotas de teste com a mesma pilha de middlewares das rotas /admin
        Route::middleware(['web', 'auth', 'club.active', 'club.onboarded'])->prefix('admin/_test')->group(function () {
            Route::get('athletes/{athlete}', fn (Athlete $athlete) => $athlete->nickname);
            Route::get('competitions/{competition}', fn (Competition $competition) => $competition->name);
            Route::get('matches/{match}', fn (FootballMatch $match) => (string) $match->id);
            Route::get('athletes', fn () => (string) Athlete::count());
        });

        $this->clubA = Club::factory()->create();
        $this->clubB = Club::factory()->create();
        $this->adminA = User::factory()->forClub($this->clubA)->create();
    }

    public function test_admin_receives_404_for_records_of_another_club(): void
    {
        $athleteB = Athlete::factory()->create(['club_id' => $this->clubB->id]);
        $competitionB = Competition::factory()->create(['club_id' => $this->clubB->id]);
        $matchB = FootballMatch::factory()->create(['club_id' => $this->clubB->id]);

        $this->actingAs($this->adminA);

        $this->get("/admin/_test/athletes/{$athleteB->id}")->assertNotFound();
        $this->get("/admin/_test/competitions/{$competitionB->id}")->assertNotFound();
        $this->get("/admin/_test/matches/{$matchB->id}")->assertNotFound();
    }

    public function test_admin_accesses_records_of_own_club(): void
    {
        $athleteA = Athlete::factory()->create(['club_id' => $this->clubA->id, 'nickname' => 'Bebel']);

        $this->actingAs($this->adminA)
            ->get("/admin/_test/athletes/{$athleteA->id}")
            ->assertOk()
            ->assertSee('Bebel');
    }

    public function test_queries_only_return_records_of_current_club(): void
    {
        Athlete::factory()->count(2)->create(['club_id' => $this->clubA->id]);
        Athlete::factory()->count(3)->create(['club_id' => $this->clubB->id]);

        $this->actingAs($this->adminA)->get('/admin/_test/athletes')->assertSeeText('2');
    }

    public function test_club_id_is_filled_from_current_club_on_create(): void
    {
        app(CurrentClub::class)->set($this->clubA);

        $athlete = Athlete::create(['nickname' => 'Tizil']);

        $this->assertSame($this->clubA->id, $athlete->club_id);
    }
}
