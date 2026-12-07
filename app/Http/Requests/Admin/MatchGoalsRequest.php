<?php

namespace App\Http\Requests\Admin;

use App\Support\CurrentClub;
use Illuminate\Foundation\Http\FormRequest;

// Formato dos gols enviados pela tela de gols; as regras do placar ficam no MatchGoalService
class MatchGoalsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(CurrentClub::class)->get() !== null;
    }

    public function rules(): array
    {
        return [
            'scored' => ['nullable', 'array'],
            'scored.*' => ['integer', 'min:0', 'max:99'],
            'own_goals' => ['nullable', 'integer', 'min:0', 'max:99'],
            'guest_goals' => ['nullable', 'integer', 'min:0', 'max:99'],
            'conceded' => ['nullable', 'array'],
            'conceded.*' => ['integer', 'min:0', 'max:99'],
        ];
    }
}
