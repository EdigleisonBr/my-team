<?php

namespace App\Rules;

use App\Models\Club;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

// RN-S01 a S03: formato, tamanho, palavras reservadas e unicidade do endereço público
class ClubSlug implements ValidationRule
{
    public function __construct(private ?int $ignoreClubId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
            $fail('Use só letras minúsculas, números e hífen.');

            return;
        }

        $length = mb_strlen($value);
        if ($length < 3 || $length > 60) {
            $fail('O endereço precisa ter de 3 a 60 caracteres.');

            return;
        }

        if (in_array($value, config('meutime.reserved_slugs'), true)) {
            $fail('Esse endereço é reservado pelo sistema. Escolha outro.');

            return;
        }

        if (! Club::isSlugAvailable($value, $this->ignoreClubId)) {
            $fail('Esse endereço já está em uso por outro time. Escolha outro.');
        }
    }

    // Mesma normalização do Str::slug, usada antes de validar
    public static function normalize(?string $value): string
    {
        return Str::slug((string) $value);
    }
}
