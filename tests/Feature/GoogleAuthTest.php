<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    /**
     * Test that redirect endpoint returns redirect URL JSON.
     */
    public function test_returns_google_oauth_redirect_url(): void
    {
        $response = $this->getJson('/api/auth/google/redirect');

        $response->assertStatus(200)
            ->assertJsonStructure(['url']);
    }
}
