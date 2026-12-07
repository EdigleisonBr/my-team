<?php

namespace Tests\Unit;

use App\Services\TeamNameNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TeamNameNormalizerTest extends TestCase
{
    public static function names(): array
    {
        return [
            ['Mega Star FC', 'megastar'],
            ['MEGASTAR', 'megastar'],
            ['Mega-Star', 'megastar'],
            ['Nonô F.C.', 'nono'],
            ['Juventude Futebol Clube', 'juventude'],
            ['Esporte Clube Vitória', 'vitoria'],
            ['Yara EC', 'yara'],
            ['Fciano', 'fciano'], // "fc" dentro de outra palavra não é removido
            ['Toca e Passa', 'tocaepassa'],
        ];
    }

    #[DataProvider('names')]
    public function test_name_is_normalized(string $name, string $expected): void
    {
        $this->assertSame($expected, TeamNameNormalizer::normalizeName($name));
    }

    public function test_reference_keeps_terms_and_empty_becomes_blank(): void
    {
        $this->assertSame('bairroipiranga', TeamNameNormalizer::normalizeReference('Bairro Ipiranga'));
        $this->assertSame('timedoseuzefc', TeamNameNormalizer::normalizeReference('Time do Seu Zé FC'));
        $this->assertSame('', TeamNameNormalizer::normalizeReference(null));
        $this->assertSame('', TeamNameNormalizer::normalizeReference('  '));
    }
}
