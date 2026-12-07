<?php

namespace Tests\Feature;

use App\Models\Club;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClubSlugTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_is_lowercase_without_accents(): void
    {
        $this->assertSame('nono-fc', Club::generateSlug('Nonô FC'));
        $this->assertSame('sao-joao-do-ipiranga', Club::generateSlug('São João  do Ipiranga!'));
    }

    public function test_slug_has_between_3_and_60_characters(): void
    {
        $this->assertSame('xv-time', Club::generateSlug('XV'));
        $this->assertLessThanOrEqual(60, mb_strlen(Club::generateSlug(str_repeat('Palmeirinha ', 10))));
    }

    public function test_reserved_and_taken_slugs_get_a_suffix(): void
    {
        Club::factory()->create(['slug' => 'nono-fc']);

        $this->assertSame('nono-fc-2', Club::generateSlug('Nonô FC'));
        $this->assertSame('admin-2', Club::generateSlug('Admin'));
        $this->assertFalse(Club::isSlugAvailable('login'));
    }
}
