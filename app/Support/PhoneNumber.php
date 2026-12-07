<?php

namespace App\Support;

// Celular no padrão brasileiro: guardado como (16) 99999-9999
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
}
