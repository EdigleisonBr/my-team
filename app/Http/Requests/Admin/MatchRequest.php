<?php

namespace App\Http\Requests\Admin;

use App\Enums\MatchStatus;
use App\Enums\Venue;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Support\CurrentClub;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

// Nova e editar partida (RN-P01 a RN-P05)
class MatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(CurrentClub::class)->get() !== null;
    }

    protected function prepareForValidation(): void
    {
        $status = MatchStatus::tryFrom((string) $this->input('status'));

        // Placar só existe em Realizada e W.O. (RN-P02)
        if ($status && ! $status->countsInStats()) {
            $this->merge(['goals_for' => null, 'goals_against' => null]);
        }

        $this->merge(['kickoff_at' => $this->input('kickoff_at') ?: null]);
    }

    public function rules(): array
    {
        $club = app(CurrentClub::class)->get();
        $scoreRequired = Rule::requiredIf(fn () => MatchStatus::tryFrom((string) $this->input('status'))?->countsInStats() ?? false);

        return [
            'competition_id' => ['required', 'integer', Rule::exists('competitions', 'id')->where('club_id', $club->id), $this->competitionIsOpen(...)],
            'played_on' => ['required', 'date', 'after:2000-01-01', 'before:2100-01-01'],
            'kickoff_at' => ['nullable', 'date_format:H:i'],
            'venue' => ['required', Rule::enum(Venue::class)],
            'opponent_team_id' => ['required', 'integer', 'exists:teams,id', Rule::notIn([$club->team_id])],
            'status' => ['required', Rule::enum(MatchStatus::class)],
            'goals_for' => [$scoreRequired, 'nullable', 'integer', 'min:0', 'max:99'],
            'goals_against' => [$scoreRequired, 'nullable', 'integer', 'min:0', 'max:99'],
            'confirm_remove_goals' => ['nullable', 'boolean'],
        ];
    }

    // Campeonato encerrado não recebe partidas. A partida que já está nele continua editável (corrigir placar, gols).
    private function competitionIsOpen(string $attribute, mixed $value, \Closure $fail): void
    {
        $match = $this->route('match');
        if ($match instanceof FootballMatch && (int) $match->competition_id === (int) $value) {
            return;
        }

        $competition = Competition::find($value);
        if ($competition !== null && ! $competition->isOngoing()) {
            $fail("O campeonato {$competition->name} está encerrado. Para incluir partidas, reabra-o em Campeonatos.");
        }
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $match = $this->route('match');

                if (! $match instanceof FootballMatch || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $assigned = $match->assignedGoals();
                $status = MatchStatus::from($this->input('status'));

                // RN-P05: deixar de ser Realizada/W.O. remove os gols, mas só com confirmação
                if (! $status->countsInStats()) {
                    $total = $assigned['for'] + $assigned['against'];
                    if ($total > 0 && ! $this->boolean('confirm_remove_goals')) {
                        $validator->errors()->add('status', "Essa partida tem {$total} gol(s) lançado(s). Confirme para removê-los ao salvar como {$status->label()}.");
                    }

                    return;
                }

                // RN-P04: o placar não pode ficar abaixo do que já foi atribuído
                foreach (['goals_for' => 'for', 'goals_against' => 'against'] as $field => $side) {
                    if ((int) $this->input($field) < $assigned[$side]) {
                        $validator->errors()->add($field, "Já existem {$assigned[$side]} gols atribuídos. Remova gols na tela de gols antes de reduzir o placar.");
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'competition_id' => 'campeonato',
            'played_on' => 'data',
            'kickoff_at' => 'hora',
            'venue' => 'mando',
            'opponent_team_id' => 'adversário',
            'status' => 'situação',
            'goals_for' => 'gols do seu time',
            'goals_against' => 'gols do adversário',
        ];
    }

    public function messages(): array
    {
        return [
            'opponent_team_id.required' => 'Escolha o adversário.',
            'opponent_team_id.not_in' => 'O adversário não pode ser o seu próprio time.',
            'goals_for.required' => 'Informe o placar.',
            'goals_against.required' => 'Informe o placar.',
            'played_on.after' => 'Informe uma data válida.',
            'played_on.before' => 'Informe uma data válida.',
        ];
    }

    // Dados prontos para gravar (sem o campo de confirmação)
    public function matchData(): array
    {
        return collect($this->validated())->except('confirm_remove_goals')->all();
    }
}
