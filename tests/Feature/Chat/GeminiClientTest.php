<?php

namespace Tests\Feature\Chat;

use App\Services\Chat\GeminiClient;
use App\Services\Chat\LlmException;
use App\Services\Chat\ToolCall;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiClientTest extends TestCase
{
    private array $tool = [
        'name' => 'search_hotels',
        'description' => 'Search hotels',
        'parameters' => ['type' => 'object', 'properties' => ['country' => ['type' => 'string']]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'chatbot.gemini.api_key' => 'test-key',
            'chatbot.gemini.model' => 'gemini-test',
        ]);
    }

    private function textReply(string $text): array
    {
        return ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => $text]]]]]];
    }

    public function test_sends_system_tools_and_messages_in_gemini_format(): void
    {
        Http::fake(['*' => Http::response($this->textReply('ok'))]);

        (new GeminiClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], [$this->tool]);

        Http::assertSent(function (Request $request) {
            $body = $request->data();

            return str_contains($request->url(), '/models/gemini-test:generateContent')
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && $body['systemInstruction']['parts'][0]['text'] === 'SYS'
                && $body['contents'][0] === ['role' => 'user', 'parts' => [['text' => 'hi']]]
                && $body['tools'][0]['functionDeclarations'][0]['name'] === 'search_hotels';
        });
    }

    public function test_sends_thinking_level_when_configured(): void
    {
        Http::fake(['*' => Http::response($this->textReply('ok'))]);

        config(['chatbot.gemini.thinking_level' => 'low']);
        (new GeminiClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], []);
        Http::assertSent(fn (Request $r) => ($r->data()['generationConfig']['thinkingConfig']['thinkingLevel'] ?? null) === 'low');

        config(['chatbot.gemini.thinking_level' => '']);
        (new GeminiClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], []);
        Http::assertSent(fn (Request $r) => !isset($r->data()['generationConfig']));
    }

    public function test_parses_text_answer(): void
    {
        Http::fake(['*' => Http::response($this->textReply('Hello'))]);

        $response = (new GeminiClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], []);

        $this->assertSame('Hello', $response->text);
        $this->assertFalse($response->hasToolCalls());
    }

    public function test_parses_function_call_and_keeps_thought_signature(): void
    {
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['role' => 'model', 'parts' => [
            ['functionCall' => ['name' => 'search_hotels', 'args' => ['country' => 'Vietnam']], 'thoughtSignature' => 'sig1'],
        ]]]]])]);

        $response = (new GeminiClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], [$this->tool]);

        $this->assertTrue($response->hasToolCalls());
        $this->assertCount(1, $response->toolCalls);
        $call = $response->toolCalls[0];
        $this->assertSame('search_hotels', $call->name);
        $this->assertSame(['country' => 'Vietnam'], $call->args);
        $this->assertSame('sig1', $call->meta['thoughtSignature']);
    }

    public function test_replays_tool_call_and_result(): void
    {
        Http::fake(['*' => Http::response($this->textReply('done'))]);

        (new GeminiClient)->chat('SYS', [
            ['role' => 'user', 'content' => 'hi'],
            ['role' => 'assistant', 'content' => null, 'tool_calls' => [
                new ToolCall('c1', 'search_hotels', ['country' => 'Vietnam'], ['thoughtSignature' => 'sig1']),
            ]],
            ['role' => 'tool', 'tool_call_id' => 'c1', 'name' => 'search_hotels', 'content' => ['hotels' => []]],
        ], [$this->tool]);

        Http::assertSent(function (Request $request) {
            $contents = $request->data()['contents'];

            return $contents[1]['role'] === 'model'
                && $contents[1]['parts'][0]['functionCall'] == ['name' => 'search_hotels', 'args' => ['country' => 'Vietnam']]
                && $contents[1]['parts'][0]['thoughtSignature'] === 'sig1'
                && $contents[2]['role'] === 'user'
                && $contents[2]['parts'][0]['functionResponse'] == ['name' => 'search_hotels', 'response' => ['hotels' => []]];
        });
    }

    public function test_parallel_tool_results_are_sent_in_one_content(): void
    {
        Http::fake(['*' => Http::response($this->textReply('done'))]);

        (new GeminiClient)->chat('SYS', [
            ['role' => 'user', 'content' => 'hi'],
            ['role' => 'assistant', 'content' => null, 'tool_calls' => [
                new ToolCall('c0', 'search_hotels', ['city' => 'Hanoi']),
                new ToolCall('c1', 'list_destinations', []),
            ]],
            ['role' => 'tool', 'tool_call_id' => 'c0', 'name' => 'search_hotels', 'content' => ['hotels' => []]],
            ['role' => 'tool', 'tool_call_id' => 'c1', 'name' => 'list_destinations', 'content' => ['destinations' => []]],
        ], [$this->tool]);

        Http::assertSent(function (Request $request) {
            $contents = $request->data()['contents'];

            return count($contents) === 3
                && count($contents[1]['parts']) === 2
                && count($contents[2]['parts']) === 2
                && $contents[2]['parts'][1]['functionResponse']['name'] === 'list_destinations';
        });
    }

    public function test_429_throws_rate_limited_exception(): void
    {
        Http::fake(['*' => Http::response(['error' => 'quota'], 429)]);

        try {
            (new GeminiClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], []);
            $this->fail('Expected LlmException');
        } catch (LlmException $e) {
            $this->assertTrue($e->rateLimited);
        }
    }

    public function test_500_throws_non_rate_limited_exception(): void
    {
        Http::fake(['*' => Http::response(['error' => 'boom'], 500)]);

        try {
            (new GeminiClient)->chat('SYS', [['role' => 'user', 'content' => 'hi']], []);
            $this->fail('Expected LlmException');
        } catch (LlmException $e) {
            $this->assertFalse($e->rateLimited);
        }
    }

    public function test_is_configured_depends_on_api_key(): void
    {
        $this->assertTrue((new GeminiClient)->isConfigured());

        config(['chatbot.gemini.api_key' => '']);
        $this->assertFalse((new GeminiClient)->isConfigured());
    }
}
