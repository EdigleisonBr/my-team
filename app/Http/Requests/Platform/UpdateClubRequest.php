<?php

namespace App\Http\Requests\Platform;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClubRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_platform_admin;
    }

    public function rules(): array
    {
        return [
            'active_until' => ['required', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['active_until' => 'ativo até'];
    }
}
