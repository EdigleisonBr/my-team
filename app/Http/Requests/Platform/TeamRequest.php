<?php

namespace App\Http\Requests\Platform;

use App\Http\Requests\Admin\OpponentRequest;

// Cadastro e edição de qualquer time do catálogo pela plataforma (RN-T05): nome, referência, escudo e cores, com a regra RN-T03
class TeamRequest extends OpponentRequest
{
    // O acesso já é garantido pelo middleware platform.admin
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team ? $this->user()->can('update', $team) : (bool) $this->user()->is_platform_admin;
    }

    public function rules(): array
    {
        $color = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return array_merge(parent::rules(), [
            'primary_color' => $color,
            'secondary_color' => $color,
            'tertiary_color' => $color,
            'colors_changed' => ['nullable', 'boolean'],
        ]);
    }

    // As cores só são gravadas quando alguém mexeu nelas: um time sem cores continua com o escudo padrão
    public function teamData(): array
    {
        $data = $this->safe()->except('colors_changed');

        return $this->boolean('colors_changed')
            ? $data
            : array_diff_key($data, array_flip(['primary_color', 'secondary_color', 'tertiary_color']));
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), ['*_color.regex' => 'Escolha uma cor válida.']);
    }
}
