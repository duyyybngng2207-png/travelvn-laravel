<?php

namespace Tests\Feature;

use Tests\Concerns\CreatesTravelSchema;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use CreatesTravelSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createTravelSchema();
    }

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')->assertStatus(200);
    }

    public function test_home_page_shows_trending_hotel_and_chatbot(): void
    {
        $this->makeHotel(['name' => 'Son Tra Riverside', 'country' => 'Vietnam', 'city' => 'Da Nang', 'price' => 85, 'is_trending' => 1]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Son Tra Riverside')
            ->assertSee('id="chatbot"', false);
    }
}
