<?php

namespace Tests\Feature;

use Tests\TestCase;

class NoIndexTest extends TestCase
{
    public function test_outside_production_pages_ask_not_to_be_indexed(): void
    {
        $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_production_pages_can_be_indexed(): void
    {
        $this->app['env'] = 'production';

        $this->get('/login')->assertHeaderMissing('X-Robots-Tag');
    }
}
