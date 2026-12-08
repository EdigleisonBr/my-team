<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Enums\GoalType;
use App\Enums\MatchStatus;
use App\Enums\Venue;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicPageTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00');
        $this->club = Club::factory()->create(['slug' => 'nono-fc']);
        $this->club->team->update(['name' => 'Nonô FC', 'reference' => 'Vila Virgínia', 'primary_color' => '#0b3d91']);
    }

    private function competition(string $name, array $extra = []): Competition
    {
        return Competition::factory()->create(array_merge([
            'club_id' => $this->club->id,
            'name' => $name,
            'slug' => Str::slug($name),
        ], $extra));
    }

    private function match(Competition $competition, array $attributes): FootballMatch
    {
        return FootballMatch::factory()->create(array_merge([
            'club_id' => $this->club->id,
            'competition_id' => $competition->id,
        ], $attributes));
    }

    private function athlete(string $nickname, array $extra = []): Athlete
    {
        return Athlete::factory()->create(array_merge(['club_id' => $this->club->id, 'nickname' => $nickname], $extra));
    }

    public function test_team_page_shows_last_match_list_campaign_scorers_and_birthdays(): void
    {
        $competition = $this->competition('Campeonato de Domingo 2026');
        $bebel = $this->athlete('Bebel', ['birth_date' => '1990-12-10']);
        $match = $this->match($competition, ['status' => MatchStatus::Played, 'goals_for' => 3, 'goals_against' => 1,
            'played_on' => '2026-12-06', 'venue' => Venue::Away, 'opponent_team_id' => Team::factory()->create(['name' => 'Mega Star'])->id]);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $bebel->id, 'quantity' => 2]);
        $match->goals()->create(['type' => GoalType::OwnGoal, 'quantity' => 1]);
        $this->match($competition, ['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null,
            'played_on' => '2026-12-13', 'kickoff_at' => '08:30', 'venue' => Venue::Home, 'opponent_team_id' => Team::factory()->create(['name' => 'Juventude'])->id]);

        $this->get('/nono-fc')
            ->assertOk()
            ->assertSee('Nonô FC')
            ->assertSee('Vila Virgínia')
            ->assertSee('Vitória')
            ->assertSee('Bebel (2) · Gol contra')     // autores na lista, mandante primeiro
            ->assertSee('Nonô FC × Juventude')        // próximo jogo
            ->assertSee('às 08:30', false)
            ->assertSee('100,0%')
            ->assertSee('Aniversariantes de dezembro')
            ->assertSee('🎂 hoje', false)
            ->assertSee('--team-primary: #0b3d91', false)
            ->assertSee('Meu Time</a> - Nonô FC | Desenvolvido por EbrTech', false)
            ->assertSee('<div class="avatar-i">1º</div>', false) // colocação no círculo do pódio
            ->assertDontSee('<div class="avatar-i" aria-hidden="true">BE</div>', false);
    }

    public function test_scorer_replay_lists_counted_matches_in_date_order(): void
    {
        $competition = $this->competition('LAF 2026');
        $bebel = $this->athlete('Bebel');
        $william = $this->athlete('William');
        $oldWilliam = $this->athlete('William', ['is_active' => false]); // mesmo apelido, outro atleta
        $rival = Team::factory()->create(['name' => 'Família Silva']);

        $first = $this->match($competition, ['status' => MatchStatus::Played, 'played_on' => '2026-11-01', 'venue' => Venue::Away,
            'goals_for' => 3, 'goals_against' => 1, 'opponent_team_id' => $rival->id]);
        $first->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $bebel->id, 'quantity' => 2]);
        $first->goals()->create(['type' => GoalType::OwnGoal, 'quantity' => 1]);
        $second = $this->match($competition, ['status' => MatchStatus::Played, 'played_on' => '2026-11-08', 'venue' => Venue::Home,
            'goals_for' => 2, 'goals_against' => 0, 'opponent_team_id' => $rival->id]);
        $second->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $william->id, 'quantity' => 1]);
        $second->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $oldWilliam->id, 'quantity' => 1]);
        $this->match($competition, ['status' => MatchStatus::Scheduled, 'played_on' => '2026-12-13', 'goals_for' => null, 'goals_against' => null]);

        $response = $this->get('/nono-fc')->assertOk()->assertSee('data-replay-open', false);

        preg_match('#<script type="application/json" id="replay-data">(.*?)</script>#s', $response->getContent(), $found);
        $replay = json_decode($found[1], true);

        // Só os jogos que contam, do mais antigo ao mais recente; o agendado fica de fora
        $this->assertCount(2, $replay['matches']);
        $this->assertSame('Família Silva 1 × 3 Nonô FC', $replay['matches'][0]['score']); // mandante primeiro
        $this->assertSame('Bebel ×2 · Gol contra', $replay['matches'][0]['scorers']);
        $this->assertSame([(string) $bebel->id => 2], $replay['matches'][0]['goals']);
        // Os dois "William" continuam separados
        $this->assertSame([(string) $william->id => 1, (string) $oldWilliam->id => 1], $replay['matches'][1]['goals']);
        $this->assertSame('William', $replay['players'][$oldWilliam->id]);
    }

    public function test_scorer_replay_needs_two_matches_with_goals(): void
    {
        $competition = $this->competition('LAF 2026');
        $match = $this->match($competition, ['status' => MatchStatus::Played, 'goals_for' => 1, 'goals_against' => 0]);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $this->athlete('Bebel')->id, 'quantity' => 1]);

        $this->get('/nono-fc')->assertOk()->assertDontSee('data-replay-open', false)->assertDontSee('replay-data', false);
    }

    public function test_page_never_shows_personal_data(): void
    {
        $competition = $this->competition('Amistosos');
        $bebel = $this->athlete('Bebel', [
            'full_name' => 'Isabel Cristina Souza',
            'phone' => '(16) 99133-5152',
            'instagram' => 'bebel.oficial',
            'birth_date' => '1990-12-03',
        ]);
        $match = $this->match($competition, ['status' => MatchStatus::Played, 'goals_for' => 1, 'goals_against' => 0]);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $bebel->id, 'quantity' => 1]);

        $this->get('/nono-fc')
            ->assertOk()
            ->assertSee('Bebel')
            ->assertDontSee('Isabel')
            ->assertDontSee('99133')
            ->assertDontSee('bebel.oficial')
            ->assertDontSee('1990');
    }

    public function test_default_competition_is_the_one_with_the_latest_played_match(): void
    {
        $old = $this->competition('Copa Antiga', ['status' => CompetitionStatus::Finished]);
        $current = $this->competition('Copa Atual');
        $this->match($old, ['status' => MatchStatus::Played, 'goals_for' => 1, 'goals_against' => 0, 'played_on' => '2026-12-06']);
        $this->match($current, ['status' => MatchStatus::Played, 'goals_for' => 1, 'goals_against' => 0, 'played_on' => '2026-11-29']);

        $this->assertSame($old->id, $this->get('/nono-fc')->viewData('competition')->id);
    }

    public function test_default_competition_without_played_matches_is_the_next_scheduled_then_the_newest(): void
    {
        $later = $this->competition('Copa Dezembro');
        $sooner = $this->competition('Copa Amanhã');
        $this->match($later, ['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null, 'played_on' => '2026-12-20']);
        $this->match($sooner, ['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null, 'played_on' => '2026-12-11']);

        $this->assertSame($sooner->id, $this->get('/nono-fc')->viewData('competition')->id);

        FootballMatch::query()->delete();
        $newest = $this->competition('Copa Nova');

        $this->assertSame($newest->id, $this->get('/nono-fc')->viewData('competition')->id);
    }

    public function test_competition_url_shows_that_competition_and_unknown_slug_is_404(): void
    {
        $this->competition('Copa A');
        $other = $this->competition('Copa B');
        $this->match($other, ['status' => MatchStatus::Played, 'goals_for' => 0, 'goals_against' => 2,
            'opponent_team_id' => Team::factory()->create(['name' => 'Furacão'])->id]);

        $this->get('/nono-fc/copa-b')->assertOk()->assertSee('Furacão')->assertSee('Derrota');
        $this->get('/nono-fc/copa-inexistente')->assertNotFound();
    }

    public function test_competition_of_another_club_is_not_reachable(): void
    {
        $otherClub = Club::factory()->create();
        Competition::factory()->create(['club_id' => $otherClub->id, 'name' => 'Copa Deles', 'slug' => 'copa-deles']);

        $this->get('/nono-fc/copa-deles')->assertNotFound();
    }

    public function test_page_without_competitions_still_works(): void
    {
        $this->get('/nono-fc')->assertOk()->assertSee('ainda não cadastrou campeonatos');
    }

    public function test_inactive_club_competition_page_is_unavailable(): void
    {
        $this->competition('Copa A');
        $this->club->forceFill(['suspended_at' => now()])->save();

        $this->get('/nono-fc/copa-a')->assertForbidden()->assertSee('Página indisponível no momento');
    }

    public function test_open_graph_tags_and_share_link(): void
    {
        $competition = $this->competition('Campeonato de Domingo 2026');
        $this->club->team->update(['shield_path' => 'escudo.webp']);
        $match = $this->match($competition, ['status' => MatchStatus::Played, 'goals_for' => 2, 'goals_against' => 0]);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $this->athlete('Bebel')->id, 'quantity' => 2]);

        $this->get('/nono-fc')
            ->assertSee('<meta property="og:title" content="Nonô FC · Campeonato de Domingo 2026">', false)
            ->assertSee('<meta property="og:description" content="1 vitória em 1 jogo · Artilheiro: Bebel (2 gols)">', false)
            ->assertSee('uploads/shields/escudo.webp', false)
            ->assertSee('https://wa.me/?text='.rawurlencode('Acompanhe o Nonô FC no Campeonato de Domingo 2026: '.route('club.show', $this->club)), false);
    }

    public function test_page_uses_at_most_five_queries_and_no_session(): void
    {
        $competition = $this->competition('Copa A');
        $bebel = $this->athlete('Bebel', ['birth_date' => '1990-12-20']);
        foreach (range(1, 5) as $day) {
            $match = $this->match($competition, ['status' => MatchStatus::Played, 'goals_for' => 2, 'goals_against' => 1,
                'played_on' => "2026-11-0{$day}", 'opponent_team_id' => Team::factory()->create()->id]);
            $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $bebel->id, 'quantity' => 2]);
        }
        $this->get('/nono-fc')->assertOk(); // aquece o cache

        DB::enableQueryLog();
        $response = $this->get('/nono-fc');
        $queries = count(DB::getQueryLog());

        $response->assertOk()->assertCookieMissing(config('session.cookie'));
        $this->assertLessThanOrEqual(5, $queries);
    }

    public function test_cached_page_is_refreshed_when_a_match_or_an_opponent_changes(): void
    {
        $competition = $this->competition('Copa A');
        $opponent = Team::factory()->create(['name' => 'Mega Star']);
        $match = $this->match($competition, ['status' => MatchStatus::Played, 'goals_for' => 1, 'goals_against' => 0, 'opponent_team_id' => $opponent->id]);
        $this->get('/nono-fc')->assertSee('Mega Star');

        $match->update(['goals_against' => 4]);
        $opponent->update(['name' => 'Mega Star Renomeado']);

        $this->get('/nono-fc')->assertSee('Mega Star Renomeado')->assertSee('Derrota');
    }

    public function test_home_lists_only_active_clients_and_links_to_their_page(): void
    {
        Club::factory()->suspended()->create()->team->update(['name' => 'Time Suspenso']);
        Club::factory()->notOnboarded()->create()->team->update(['name' => 'Time Novo']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Nonô FC')
            ->assertSee(route('club.show', $this->club), false)
            ->assertDontSee('Time Suspenso')
            ->assertDontSee('Time Novo')
            ->assertSee('Já sou cliente');
    }

    public function test_two_segment_auth_routes_are_not_captured_by_the_team_page(): void
    {
        $this->get('/reset-password/abc?email=a@b.com')->assertOk()->assertDontSee('Desenvolvido por EbrTech');
    }
}
