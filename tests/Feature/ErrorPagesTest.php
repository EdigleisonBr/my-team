<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_found_page_is_in_portuguese(): void
    {
        $this->get('/time-que-nao-existe')->assertNotFound()->assertSee('Página não encontrada')->assertSee('Ir para a página inicial');
    }

    public function test_forbidden_page_is_in_portuguese(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden()->assertSee('Acesso não permitido');
    }
}
