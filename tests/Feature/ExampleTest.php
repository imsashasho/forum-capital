<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_news_index_is_reachable(): void
    {
        $response = $this->get('/uk/news');

        $response->assertStatus(200);
    }
}
