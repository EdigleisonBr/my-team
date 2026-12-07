<?php

namespace Tests\Unit;

use Illuminate\Support\Carbon;
use Tests\TestCase;

class DateLocaleTest extends TestCase
{
    public function test_dates_are_formatted_in_brazilian_portuguese(): void
    {
        $date = Carbon::create(2026, 12, 13, 9, 0);

        $this->assertSame('pt_BR', app()->getLocale());
        $this->assertSame('America/Sao_Paulo', config('app.timezone'));
        $this->assertSame('domingo, 13 de dezembro de 2026', $date->translatedFormat('l, d \d\e F \d\e Y'));
        $this->assertSame('13/12/2026 09:00', $date->format('d/m/Y H:i'));
    }
}
