<?php

namespace Tests\Unit;

use App\View\Components\Shield;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ShieldInitialsTest extends TestCase
{
    // Casos dos protótipos (docs/prototipos/shared/data.js)
    public static function names(): array
    {
        return [
            ['Nonô FC', 'NFC'],
            ['Amigos FC', 'AFC'],
            ['Arsenal DC', 'ADC'],
            ['Mega Star', 'MS'],
            ['Família Silva', 'FS'],
            ['Toca e Passa FC', 'TP'],
            ['Borracharia', 'BOR'],
            ['Juventude', 'JUV'],
            ['Ébano', 'EBA'],
        ];
    }

    #[DataProvider('names')]
    public function test_initials_follow_prototype_rules(string $name, string $expected): void
    {
        $this->assertSame($expected, Shield::initialsFor($name));
    }
}
