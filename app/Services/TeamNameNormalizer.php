<?php

namespace App\Services;

use Illuminate\Support\Str;

class TeamNameNormalizer
{
    // Termos que não diferenciam times ("Mega Star FC" = "Mega Star")
    private const IGNORED_TERMS = '(futebol clube|esporte clube|f\.c\.|fc|ec)';

    // RN-T03: minúsculas, sem acento, sem os termos ignorados e só a-z e 0-9
    public static function normalizeName(?string $name): string
    {
        $value = Str::lower(Str::ascii((string) $name));
        $value = preg_replace('/(?<![a-z0-9])'.self::IGNORED_TERMS.'(?![a-z0-9])/', ' ', $value);

        return self::onlyAlphanumeric($value);
    }

    // A referência segue a mesma regra, sem remover termos; vazia vira ''
    public static function normalizeReference(?string $reference): string
    {
        return self::onlyAlphanumeric(Str::lower(Str::ascii((string) $reference)));
    }

    private static function onlyAlphanumeric(string $value): string
    {
        return mb_substr(preg_replace('/[^a-z0-9]/', '', $value), 0, 80);
    }
}
