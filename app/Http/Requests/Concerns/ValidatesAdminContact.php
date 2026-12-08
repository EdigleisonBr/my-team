<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneNumber;

// Contato de um administrador de time: celular obrigatório (é o login) e e-mail opcional, ambos únicos
trait ValidatesAdminContact
{
    protected function normalizeContact(): void
    {
        $phone = trim((string) $this->input('phone'));
        $email = mb_strtolower(trim((string) $this->input('email')));

        $this->merge([
            // Válido vira 5516991335152; inválido segue como foi digitado, para a validação recusar
            'phone' => PhoneNumber::normalize($phone) ?? ($phone === '' ? null : $phone),
            'email' => $email === '' ? null : $email,
        ]);
    }

    protected function contactRules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^55\d{10,11}$/', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
        ];
    }

    protected function contactMessages(): array
    {
        return [
            'phone.regex' => PhoneNumber::MESSAGE,
            'phone.unique' => 'Esse celular já é usado por outro usuário.',
            'email.unique' => 'Esse e-mail já é usado por outro usuário.',
        ];
    }
}
