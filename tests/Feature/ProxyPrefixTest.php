<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProxyPrefixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Set app.url to simulate proxy prefix
        Config::set('app.url', 'http://localhost:8000/proxy/8000');
    }

    public function test_request_with_proxy_prefix_matches_route(): void
    {
        // Make a request to the prefixed URL
        $response = $this->get('/proxy/8000/login');

        // It should match the /login route and return 200 OK
        $response->assertStatus(200);
    }
}
