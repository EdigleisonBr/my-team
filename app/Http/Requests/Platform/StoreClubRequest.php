<?php

namespace App\Http\Requests\Platform;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreClubRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_platform_admin;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'team_name' => ['required', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:80'],
            'responsible_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'active_until' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    // Um time do catálogo só pode pertencer a um cliente (clubs.team_id é único)
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $team = Team::findByIdentity($this->input('team_name'), $this->input('reference'));

                if ($team?->club()->exists()) {
                    $validator->errors()->add('team_name', 'Já existe um cliente com esse nome e referência. Informe outra referência.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'team_name' => 'nome do time',
            'reference' => 'referência',
            'responsible_name' => 'nome do responsável',
            'email' => 'e-mail',
            'active_until' => 'ativo até',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Esse e-mail já é usado por outro usuário.',
        ];
    }
}
