<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The API host's root sends visitors to the frontend.
     */
    public function test_root_redirects_to_the_frontend(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/'));
    }
}
