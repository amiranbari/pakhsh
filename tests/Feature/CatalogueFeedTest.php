<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_catalogue_feed_is_served_on_the_php_url(): void
    {
        $this->get('/catalogue-feed.php')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertSee('globalThis.catalogueData', false);
    }

    public function test_the_catalogue_feed_is_still_served_on_the_js_url(): void
    {
        $this->get('/catalogue-feed.js')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertSee('globalThis.catalogueData', false);
    }
}
