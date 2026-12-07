<?php

namespace App\Services;

use App\Enums\GoalType;
use App\Enums\Venue;
use App\Models\FootballMatch;
use App\Models\MatchGoal;
use App\Models\Team;
use Illuminate\Support\Collection;

// Texto pronto para o Instagram (RN-I01 e RN-I02), com o mandante primeiro
class InstagramCaptionBuilder
{
    public function build(FootballMatch $match, Team $own): string
    {
        $match->loadMissing(['opponent', 'competition', 'goals.athlete']);

        $score = $match->venue === Venue::Home
            ? "{$own->name} {$match->goals_for} x {$match->goals_against} {$match->opponent->name}"
            : "{$match->opponent->name} {$match->goals_against} x {$match->goals_for} {$own->name}";

        $lines = ["⚽ {$score}", "🏆 {$match->competition->name}"];

        $scorers = $this->scorers($match->goals);
        if ($scorers !== '') {
            $lines[] = '';
            $lines[] = "Gols: {$scorers}";
        }

        $lines[] = '';
        $lines[] = '#'.$this->hashtag($own->name).' #FutebolAmador';

        return implode("\n", $lines);
    }

    // Atletas por quantidade (com @ quando tiverem Instagram), depois convidado e gol contra
    private function scorers(Collection $goals): string
    {
        $order = [GoalType::Athlete->value => 0, GoalType::Guest->value => 1, GoalType::OwnGoal->value => 2];

        return $goals
            ->groupBy(fn (MatchGoal $goal) => $goal->type === GoalType::Athlete ? 'a'.$goal->athlete_id : $goal->type->value)
            ->map(function (Collection $group) {
                $goal = $group->first();
                $athlete = $goal->type === GoalType::Athlete ? $goal->athlete : null;

                return [
                    'type' => $goal->type->value,
                    'label' => $athlete ? ($athlete->instagram ? '@'.$athlete->instagram : $athlete->nickname) : $goal->type->label(),
                    'sort' => mb_strtolower($athlete?->nickname ?? ''),
                    'quantity' => (int) $group->sum('quantity'),
                ];
            })
            ->sort(fn (array $a, array $b) => [$order[$a['type']], -$a['quantity'], $a['sort']] <=> [$order[$b['type']], -$b['quantity'], $b['sort']])
            ->map(fn (array $scorer) => $scorer['label'].($scorer['quantity'] > 1 ? " ({$scorer['quantity']})" : ''))
            ->join(' · ');
    }

    // "Nonô FC" → "NonôFC": hashtag só aceita letras, números e "_"
    private function hashtag(string $name): string
    {
        return preg_replace('/[^\pL\pN_]+/u', '', $name);
    }
}
