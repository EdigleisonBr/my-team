<?php

namespace App\Http\Requests\Platform;

use App\Http\Requests\Concerns\ValidatesAdminContact;
use Illuminate\Foundation\Http\FormRequest;

class StoreClubAdminRequest extends FormRequest
{
    use ValidatesAdminContact;

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_platform_admin;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContact();
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:120'], ...$this->contactRules()];
    }

    public function attributes(): array
    {
        return ['name' => 'nome', 'phone' => 'celular', 'email' => 'e-mail'];
    }

    public function messages(): array
    {
        return $this->contactMessages();
    }
}
