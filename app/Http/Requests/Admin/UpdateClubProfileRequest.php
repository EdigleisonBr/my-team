<?php

namespace App\Http\Requests\Admin;

use App\Models\Team;
use App\Rules\ClubSlug;
use App\Support\CurrentClub;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Dados do time: usado no passo a passo do primeiro acesso e em "Dados do time" (seção 6.3.2 e 6.3.10)
class UpdateClubProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(CurrentClub::class)->get() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => ClubSlug::normalize($this->input('slug')),
            'responsible_phone' => $this->formatPhone($this->input('responsible_phone')),
        ]);
    }

    public function rules(): array
    {
        $club = app(CurrentClub::class)->get();
        $color = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return [
            'name' => ['required', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:80'],
            'shield' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('meutime.shield.max_kb')],
            'remove_shield' => ['nullable', 'boolean'],
            'primary_color' => $color,
            'secondary_color' => $color,
            'tertiary_color' => $color,
            'responsible_name' => ['required', 'string', 'max:120'],
            'responsible_phone' => ['nullable', 'string', 'regex:/^(\(\d{2}\) \d{4,5}-\d{4}|\d{12,13})$/'],
            'slug' => ['required', new ClubSlug($club?->id)],
        ];
    }

    // RN-T03: nome + referência não podem repetir outro time do catálogo
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['name', 'reference'])) {
                    return;
                }

                $existing = Team::findByIdentity((string) $this->input('name'), $this->input('reference'));

                if ($existing && $existing->id !== app(CurrentClub::class)->get()?->team_id) {
                    $validator->errors()->add('reference', filled($this->input('reference'))
                        ? 'Já existe um time com esse nome e essa referência. Informe outra referência.'
                        : 'Já existe um time com esse nome. Informe uma referência para diferenciar (ex.: bairro ou cidade).');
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
            'primary_color' => 'cor principal',
            'secondary_color' => 'segunda cor',
            'tertiary_color' => 'terceira cor',
            'responsible_name' => 'nome do responsável',
            'responsible_phone' => 'celular',
            'slug' => 'endereço',
        ];
    }

    public function messages(): array
    {
        return [
            'shield.max' => 'O escudo pode ter no máximo 2 MB.',
            'shield.image' => 'Envie uma imagem JPG, PNG ou WebP.',
            'shield.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'responsible_phone.regex' => 'Informe o celular com DDD, ex.: (16) 99999-9999.',
            '*_color.regex' => 'Escolha uma cor válida.',
        ];
    }

    // Guarda o celular no formato (16) 99999-9999; vazio vira nulo
    private function formatPhone(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return match (strlen($digits)) {
            0 => null,
            10 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6)),
            11 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7)),
            default => $digits, // fora do padrão: a validação recusa ou aceita com DDI
        };
    }
}
