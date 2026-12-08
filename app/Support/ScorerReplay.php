<?php

namespace App\Support;

use App\Enums\MatchStatus;
use App\Models\Team;
use Illuminate\Support\Collection;

// Replay da artilharia da página pública: os jogos que contam (Realizada e W.O.), do mais antigo ao mais recente,
// com os gols de cada atleta. Somados jogo a jogo, terminam iguais ao card de artilharia.
final class ScorerReplay
{
    // Com menos jogos com gol não há evolução para mostrar
    private const MIN_MATCHES_WITH_GOALS = 2;

    /**
     * @param  Collection<int, PublicMatch>  $matches  do mais recente ao mais antigo, como na página
     * @return array{players: array<int, string>, matches: list<array>}|null
     */
    public static function from(Collection $matches, Team $team): ?array
    {
        $counted = $matches->filter(fn (PublicMatch $match) => $match->countsInStats())->reverse()->values();

        if ($counted->filter(fn (PublicMatch $match) => $match->athleteGoals !== [])->count() < self::MIN_MATCHES_WITH_GOALS) {
            return null;
        }

        $players = [];
        $replayMatches = $counted->map(function (PublicMatch $match) use ($team, &$players) {
            $goals = [];
            foreach ($match->athleteGoals as [$id, $nickname, $quantity]) {
                $players[$id] = $nickname;
                $goals[$id] = $quantity;
            }

            // Mandante primeiro, como no resto da página
            [$home, $away] = $match->sides($team);

            return [
                'date' => mb_strtoupper($match->date->translatedFormat('D, d/m')),
                'score' => "{$home['team']->name} {$home['goals']} × {$away['goals']} {$away['team']->name}",
                'scorers' => $match->status === MatchStatus::Walkover
                    ? 'W.O.'
                    : collect($match->scorers)->map(fn (array $scorer) => $scorer[0].($scorer[1] > 1 ? " ×{$scorer[1]}" : ''))->join(' · '),
                'goals' => (object) $goals,
            ];
        })->all();

        return ['players' => (object) $players, 'matches' => $replayMatches];
    }
}
