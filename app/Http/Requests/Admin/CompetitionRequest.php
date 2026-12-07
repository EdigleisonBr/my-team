<?php

namespace App\Http\Requests\Admin;

use App\Models\Competition;
use App\Support\CurrentClub;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

// Criar e renomear campeonato (RN-K01): nome livre, único no time
class CompetitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(CurrentClub::class)->get() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => preg_replace('/\s+/', ' ', trim((string) $this->input('name'))),
            'is_ongoing' => $this->boolean('is_ongoing'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'is_ongoing' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('name')) {
                    return;
                }

                if (Competition::nameTaken($this->input('name'), $this->route('competition')?->id)) {
                    $validator->errors()->add('name', 'Já existe um campeonato com esse nome.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nome'];
    }
}
