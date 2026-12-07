<?php

namespace App\View\Components;

use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

class Shield extends Component
{
    // Siglas que entram inteiras nas iniciais ("Nonô FC" → "NFC")
    private const SUFFIXES = ['FC', 'EC', 'AC', 'DC', 'SC', 'EF', 'FF'];

    // Palavras ignoradas nas iniciais ("Toca e Passa" → "TP")
    private const STOPWORDS = ['e', 'de', 'da', 'do', 'das', 'dos'];

    public string $name;

    public ?string $imageUrl;

    public string $primary;

    public string $secondary;

    public string $tertiary;

    public string $initials;

    public string $clipId;

    /**
     * @param  object  $team  Qualquer objeto com name, shield_path e as cores (o model Team, a partir da E1)
     */
    public function __construct(object $team, public int $size = 48, public bool $lazy = false)
    {
        $this->name = (string) $team->name;
        $this->imageUrl = ! empty($team->shield_path) ? asset(config('meutime.shield.directory').'/'.$team->shield_path) : null;

        // Cores com fallback para o verde-petróleo do sistema
        $this->primary = $this->color($team->primary_color ?? null, config('meutime.default_colors.primary'));
        $this->secondary = $this->color($team->secondary_color ?? null, '#ffffff');
        $this->tertiary = $this->color($team->tertiary_color ?? null, $this->secondary);

        $this->initials = self::initialsFor($this->name);
        $this->clipId = 'shield-'.Str::lower(Str::random(8));
    }

    public function render(): View
    {
        return view('components.shield');
    }

    // Gera as iniciais do escudo: "Mega Star" → "MS", "Borracharia" → "BOR", "Amigos FC" → "AFC"
    public static function initialsFor(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $suffix = '';
        $significant = [];

        foreach ($words as $word) {
            if (in_array(mb_strtoupper($word), self::SUFFIXES, true)) {
                $suffix = mb_strtoupper($word);
            } elseif ($word !== '' && ! in_array(mb_strtolower($word), self::STOPWORDS, true)) {
                $significant[] = $word;
            }
        }

        if ($significant === []) {
            return $suffix !== '' ? $suffix : '?';
        }

        if (count($significant) === 1) {
            $word = Str::ascii($significant[0]);

            return $suffix !== ''
                ? mb_strtoupper(mb_substr($word, 0, 1)).$suffix
                : mb_strtoupper(mb_substr($word, 0, 3));
        }

        return mb_strtoupper(Str::ascii(mb_substr($significant[0], 0, 1).mb_substr($significant[1], 0, 1)));
    }

    // Aceita só cores no formato #rrggbb (o texto vai direto para o SVG)
    private function color(?string $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $fallback;
    }
}
