<?php

namespace App\Http\Requests\Admin;

use App\Services\TeamCatalogService;
use App\Support\CurrentClub;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Adversário: cadastro rápido e edição (nome, referência e escudo), com a regra RN-T03
class OpponentRequest extends FormRequest
{
    // Na edição, só o time que criou e enquanto ninguém mais jogou contra (RN-T05)
    public function authorize(): bool
    {
        $team = $this->route('team');

        return app(CurrentClub::class)->get() !== null
            && ($team === null || $this->user()->can('update', $team));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => preg_replace('/\s+/', ' ', trim((string) $this->input('name'))),
            'reference' => preg_replace('/\s+/', ' ', trim((string) $this->input('reference'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', 'regex:/[\pL\pN]/u'],
            'reference' => ['nullable', 'string', 'max:80'],
            'shield' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('meutime.shield.max_kb')],
            'remove_shield' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['name', 'reference'])) {
                    return;
                }

                $problem = app(TeamCatalogService::class)
                    ->identityProblem($this->input('name'), $this->input('reference'), $this->route('team')?->id);

                if ($problem !== null) {
                    $validator->errors()->add('reference', $problem);
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome do time',
            'reference' => 'referência',
            'shield' => 'escudo',
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Informe um nome com letras ou números.',
            'shield.max' => 'O escudo pode ter no máximo 2 MB.',
            'shield.image' => 'Envie uma imagem JPG, PNG ou WebP.',
            'shield.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
        ];
    }
}
