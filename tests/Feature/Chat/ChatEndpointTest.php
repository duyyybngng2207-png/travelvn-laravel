<?php

namespace Tests\Feature\Chat;

use App\Services\Chat\ChatAssistant;
use App\Services\Chat\LlmClient;
use App\Services\Chat\LlmException;
use App\Services\Chat\LlmResponse;
use App\Services\Chat\ToolCall;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\Concerns\CreatesTravelSchema;
use Tests\TestCase;
use Throwable;

class ChatEndpointTest extends TestCase
{
    use CreatesTravelSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createTravelSchema();
    }

    /** Thay client AI trong container bằng client giả. $responses: LlmResponse hoặc Throwable (ném ra). */
    private function bindClient(array $responses, bool $configured = true): void
    {
        $client = new class($responses, $configured) implements LlmClient
        {
            public function __construct(private array $responses, private bool $configured) {}

            public function chat(string $system, array $messages, array $tools): LlmResponse
            {
                $next = count($this->responses) > 1 ? array_shift($this->responses) : $this->responses[0];
                if ($next instanceof Throwable) {
                    throw $next;
                }

                return $next;
            }

            public function isConfigured(): bool
            {
                return $this->configured;
            }
        };

        $this->app->instance(LlmClient::class, $client);
    }

    public function test_returns_reply_and_cards_and_stores_history(): void
    {
        $hotel = $this->makeHotel(['name' => 'Son Tra Riverside', 'city' => 'Da Nang', 'price' => 85]);
        $this->bindClient([
            new LlmResponse(null, [new ToolCall('c1', 'search_hotels', ['city' => 'Da Nang'])]),
            new LlmResponse(json_encode(['reply' => 'Here you go', 'hotel_ids' => [$hotel->id], 'reasons' => []])),
        ]);

        $response = $this->postJson('/chat', ['message' => 'Da Nang under $100']);

        $response->assertOk()
            ->assertJsonPath('reply', 'Here you go')
            ->assertJsonPath('configured', true)
            ->assertJsonPath('hotels.0.name', 'Son Tra Riverside')
            ->assertJsonPath('hotels.0.price', 85);
        $this->assertCount(2, session('chatbot.history'));
    }

    public function test_message_is_required_and_max_500(): void
    {
        $this->bindClient([new LlmResponse('hi')]);

        $this->postJson('/chat', ['message' => ''])->assertStatus(422);
        $this->postJson('/chat', ['message' => str_repeat('a', 501)])->assertStatus(422);
        $this->postJson('/chat', ['message' => str_repeat('a', 500)])->assertOk();
    }

    public function test_not_configured_returns_message_without_calling_api(): void
    {
        config(['chatbot.provider' => 'gemini', 'chatbot.gemini.api_key' => '']);
        Http::fake();

        $this->postJson('/chat', ['message' => 'hi'])
            ->assertOk()
            ->assertJsonPath('configured', false)
            ->assertJsonPath('reply', ChatAssistant::NOT_CONFIGURED_MESSAGE)
            ->assertJsonPath('hotels', []);
        Http::assertNothingSent();
    }

    public function test_provider_error_returns_friendly_message(): void
    {
        Log::spy();

        foreach ([new LlmException('Gemini HTTP 429', true), new RuntimeException('anything')] as $error) {
            $this->bindClient([$error]);

            $this->postJson('/chat', ['message' => 'hi'])
                ->assertOk()
                ->assertJsonPath('reply', ChatAssistant::BUSY_MESSAGE)
                ->assertJsonPath('hotels', []);
        }

        Log::shouldHaveReceived('warning')->twice();
    }

    public function test_throttle_after_10_requests(): void
    {
        $this->bindClient([new LlmResponse('hi')]);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/chat', ['message' => 'hi'])->assertOk();
        }
        $this->postJson('/chat', ['message' => 'hi'])->assertStatus(429);
    }

    public function test_reset_clears_history(): void
    {
        $this->withSession(['chatbot.history' => [['role' => 'user', 'content' => 'x']]])
            ->postJson('/chat/reset')
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertNull(session('chatbot.history'));
    }
}
