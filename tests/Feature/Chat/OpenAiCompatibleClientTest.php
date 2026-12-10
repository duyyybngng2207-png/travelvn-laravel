<?php

namespace Tests\Feature\Chat;

use App\Services\Chat\GeminiClient;
use App\Services\Chat\LlmClient;
use App\Services\Chat\LlmException;
use App\Services\Chat\OpenAiCompatibleClient;
use App\Services\Chat\ToolCall;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAiCompatibleClientTest extends TestCase
{
    private array $tool = [
        'name' => 'search_hotels',
        'description' => 'Search hotels',
        'parameters' => ['type' => 'object', 'properties' => ['city' => ['type' => 'string']]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'chatbot.openai.api_key' => 'k',
            'chatbot.openai.model' => 'test-model',
            'chatbot.openai.base_url' => 'https://api.example.com/v1',
        ]);
    }

    private function message(array $message): array
    {
        return ['choices' => [['message' => $message]]];
    }

    public function test_sends_openai_chat_completions_format(): void
    {
        Http::fake(['*' => Http::response($this->message(['role' => 'assistant', 'content' => 'ok']))]);

        $response = (new OpenAiCompatibleClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], [$this->tool]);

        $this->assertSame('ok', $response->text);
        Http::assertSent(function (Request $request) {
            $body = $request->data();

            return $request->url() === 'https://api.example.com/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer k')
                && $body['model'] === 'test-model'
                && $body['messages'][0] === ['role' => 'system', 'content' => 'SYS']
                && $body['messages'][1] === ['role' => 'user', 'content' => 'hi']
                && $body['tools'][0] === ['type' => 'function', 'function' => $this->tool];
        });
    }

    public function test_parses_tool_calls(): void
    {
        Http::fake(['*' => Http::response($this->message(['role' => 'assistant', 'content' => null, 'tool_calls' => [
            ['id' => 't1', 'type' => 'function', 'function' => ['name' => 'search_hotels', 'arguments' => '{"city":"Paris"}']],
            ['id' => 't2', 'type' => 'function', 'function' => ['name' => 'search_hotels', 'arguments' => 'not json']],
        ]]))]);

        $response = (new OpenAiCompatibleClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], [$this->tool]);

        $this->assertCount(2, $response->toolCalls);
        $this->assertSame('t1', $response->toolCalls[0]->id);
        $this->assertSame(['city' => 'Paris'], $response->toolCalls[0]->args);
        $this->assertSame([], $response->toolCalls[1]->args);
    }

    public function test_replays_tool_messages(): void
    {
        Http::fake(['*' => Http::response($this->message(['role' => 'assistant', 'content' => 'done']))]);

        (new OpenAiCompatibleClient)->chat('SYS', [
            ['role' => 'user', 'content' => 'hi'],
            ['role' => 'assistant', 'content' => null, 'tool_calls' => [new ToolCall('t1', 'search_hotels', ['city' => 'Paris'])]],
            ['role' => 'tool', 'tool_call_id' => 't1', 'name' => 'search_hotels', 'content' => ['hotels' => []]],
        ], [$this->tool]);

        Http::assertSent(function (Request $request) {
            $messages = $request->data()['messages'];

            return $messages[2]['role'] === 'assistant'
                && $messages[2]['tool_calls'][0] === ['id' => 't1', 'type' => 'function', 'function' => ['name' => 'search_hotels', 'arguments' => '{"city":"Paris"}']]
                && $messages[3] === ['role' => 'tool', 'tool_call_id' => 't1', 'content' => '{"hotels":[]}'];
        });
    }

    public function test_no_key_omits_authorization_for_local_models(): void
    {
        config(['chatbot.openai.api_key' => '', 'chatbot.openai.base_url' => 'http://localhost:11434/v1']);
        Http::fake(['*' => Http::response($this->message(['role' => 'assistant', 'content' => 'ok']))]);

        $client = new OpenAiCompatibleClient;
        $this->assertTrue($client->isConfigured());
        $client->chat('SYS', [['role' => 'user', 'content' => 'hi']], []);

        Http::assertSent(fn (Request $request) => !$request->hasHeader('Authorization'));
    }

    public function test_default_openai_url_without_key_is_not_configured(): void
    {
        config(['chatbot.openai.api_key' => '', 'chatbot.openai.base_url' => 'https://api.openai.com/v1']);

        $this->assertFalse((new OpenAiCompatibleClient)->isConfigured());
    }

    public function test_429_throws_rate_limited_exception(): void
    {
        Http::fake(['*' => Http::response([], 429)]);

        try {
            (new OpenAiCompatibleClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], []);
            $this->fail('Expected LlmException');
        } catch (LlmException $e) {
            $this->assertTrue($e->rateLimited);
        }
    }

    public function test_container_resolves_client_by_provider(): void
    {
        config(['chatbot.provider' => 'openai']);
        $this->assertInstanceOf(OpenAiCompatibleClient::class, app(LlmClient::class));

        config(['chatbot.provider' => 'gemini']);
        $this->assertInstanceOf(GeminiClient::class, app(LlmClient::class));
    }
}
