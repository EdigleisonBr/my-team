<?php

namespace App\Support;

use App\Models\Team;

// Cores da página pública a partir das cores do time (seção 10), sempre com contraste para o texto branco do cabeçalho
final class TeamTheme
{
    public function __construct(
        public readonly string $primary,
        public readonly string $secondary,
        public readonly string $dark,
        /** @var list<string> Cores cadastradas, para as bolinhas do cabeçalho */
        public readonly array $swatches,
    ) {}

    public static function for(Team $team): self
    {
        $defaults = config('meutime.default_colors');
        $swatches = array_values(array_filter(
            [$team->primary_color, $team->secondary_color, $team->tertiary_color],
            fn (?string $color) => self::valid($color),
        ));

        $primary = self::valid($team->primary_color) ? strtolower($team->primary_color) : $defaults['primary'];

        // Time de cor clara (amarelo, branco): escurece para o texto branco continuar legível
        if (self::luminance($primary) > 0.45) {
            $primary = self::darken($primary, 0.45);
        }

        // O degradê termina na terceira cor quando ela é mais escura; senão, numa versão escura da principal
        $tertiary = self::valid($team->tertiary_color) ? strtolower($team->tertiary_color) : null;
        $dark = $tertiary !== null && self::luminance($tertiary) < self::luminance($primary)
            ? $tertiary
            : self::darken($primary, 0.45);

        $secondary = self::valid($team->secondary_color) ? strtolower($team->secondary_color) : $defaults['secondary'];

        return new self($primary, $secondary, $dark, $swatches);
    }

    private static function valid(?string $color): bool
    {
        return is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1;
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    // Luminância relativa (WCAG), de 0 (preto) a 1 (branco)
    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function (int $channel) {
            $value = $channel / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private static function darken(string $hex, float $amount): string
    {
        return '#'.implode('', array_map(
            fn (int $channel) => str_pad(dechex((int) round($channel * (1 - $amount))), 2, '0', STR_PAD_LEFT),
            self::rgb($hex),
        ));
    }
}
