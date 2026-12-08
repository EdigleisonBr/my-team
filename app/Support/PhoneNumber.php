<?php

namespace App\Support;

// Celular no padrão brasileiro: exibido como (16) 99999-9999 e, no login, guardado só com dígitos e DDI (5516999999999)
class PhoneNumber
{
    // Aceita o formato com DDD ou só dígitos com DDI (12 ou 13 dígitos)
    public const PATTERN = '/^(\(\d{2}\) \d{4,5}-\d{4}|\d{12,13})$/';

    public const MESSAGE = 'Informe o celular com DDD, ex.: (16) 99999-9999.';

    // Formata o que foi digitado; vazio vira nulo
    public static function format(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return match (strlen($digits)) {
            0 => null,
            10 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6)),
            11 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7)),
            default => $digits, // fora do padrão: a validação recusa ou aceita com DDI
        };
    }

    // Do jeito que a pessoa digitar ("(16) 99133-5152", "16991335152", "+55 16 ...") para 5516991335152; inválido vira nulo
    public static function normalize(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        if (in_array(strlen($digits), [10, 11], true)) {
            $digits = '55'.$digits;
        }

        return preg_match('/^55\d{10,11}$/', $digits) ? $digits : null;
    }

    // 5516991335152 → (16) 99133-5152
    public static function display(?string $normalized): ?string
    {
        return $normalized === null ? null : self::format(substr($normalized, 2));
    }

    // Valor para reexibir num campo (ex.: old('phone') depois de um erro): formatado se válido, senão como veio
    public static function forInput(?string $value): string
    {
        return self::display(self::normalize($value)) ?? (string) $value;
    }
}
