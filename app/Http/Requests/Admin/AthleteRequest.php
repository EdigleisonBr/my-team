<?php

namespace App\Http\Requests\Admin;

use App\Models\Athlete;
use App\Support\CurrentClub;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Cadastro e edição de atleta (RN-A02 a RN-A04): só o apelido é obrigatório
class AthleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(CurrentClub::class)->get() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nickname' => trim((string) $this->input('nickname')),
            'full_name' => trim((string) $this->input('full_name')) ?: null,
            'phone' => PhoneNumber::format($this->input('phone')),
            'instagram' => $this->normalizeInstagram($this->input('instagram')),
            'is_goalkeeper' => $this->boolean('is_goalkeeper'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nickname' => ['required', 'string', 'max:40'],
            'full_name' => ['nullable', 'string', 'max:120'],
            'birth_date' => ['nullable', 'date', 'after:1900-01-01', 'before_or_equal:today'],
            'phone' => ['nullable', 'string', 'regex:'.PhoneNumber::PATTERN],
            'instagram' => ['nullable', 'string', 'max:30', 'regex:/^[a-z0-9._]+$/'],
            'is_goalkeeper' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    // RN-A03: apelido único entre os atletas ativos do time
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('nickname') || ! $this->boolean('is_active')) {
                    return;
                }

                $athlete = $this->route('athlete');

                if (Athlete::nicknameTaken($this->input('nickname'), $athlete?->id)) {
                    $validator->errors()->add('nickname', 'Já existe um atleta ativo com esse apelido. Use outro para diferenciar (ex.: "Zé Goleiro").');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'nickname' => 'apelido',
            'full_name' => 'nome completo',
            'birth_date' => 'data de nascimento',
            'phone' => 'celular',
            'instagram' => 'Instagram',
        ];
    }

    public function messages(): array
    {
        return [
            'birth_date.after' => 'Informe uma data de nascimento válida.',
            'birth_date.before_or_equal' => 'A data de nascimento não pode ser no futuro.',
            'phone.regex' => PhoneNumber::MESSAGE,
            'instagram.regex' => 'Use só letras, números, ponto e sublinhado, como no perfil do Instagram.',
        ];
    }

    // RN-A04: guarda sem "@"; aceita também o link do perfil colado
    private function normalizeInstagram(?string $value): ?string
    {
        $value = trim((string) $value);

        if (preg_match('#instagram\.com/([^/?\s]+)#i', $value, $match)) {
            $value = $match[1];
        }

        return mb_strtolower(ltrim($value, '@')) ?: null;
    }
}
