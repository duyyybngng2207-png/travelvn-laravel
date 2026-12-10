<?php

namespace App\Services\Chat;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Gọi mọi API theo chuẩn OpenAI /chat/completions:
 *   - OpenAI (cần OPENAI_API_KEY)
 *   - Ollama chạy trên máy: OPENAI_BASE_URL=http://localhost:11434/v1, không cần key
 * Đổi tin nhắn dạng trung gian (xem LlmClient) sang định dạng OpenAI: arguments là chuỗi JSON.
 */
class OpenAiCompatibleClient implements LlmClient
{
    public function isConfigured(): bool
    {
        if (trim((string) config('chatbot.openai.model')) === '') {
            return false;
        }

        // Có key là đủ. Không có key thì chỉ chấp nhận server tự chạy (Ollama...), không phải api.openai.com
        return trim((string) config('chatbot.openai.api_key')) !== ''
            || !str_contains((string) config('chatbot.openai.base_url'), 'api.openai.com');
    }

    public function chat(string $system, array $messages, array $tools): LlmResponse
    {
        $body = [
            'model' => config('chatbot.openai.model'),
            'messages' => array_merge(
                [['role' => 'system', 'content' => $system]],
                array_map(fn (array $m) => $this->toMessage($m), $messages),
            ),
        ];
        if ($tools !== []) {
            $body['tools'] = array_map(fn (array $t) => ['type' => 'function', 'function' => $t], $tools);
        }

        $request = Http::timeout((int) config('chatbot.timeout'));
        $key = trim((string) config('chatbot.openai.api_key'));
        if ($key !== '') {
            $request = $request->withToken($key);
        }

        try {
            $response = $request->post(rtrim((string) config('chatbot.openai.base_url'), '/') . '/chat/completions', $body);
        } catch (ConnectionException $e) {
            throw new LlmException('OpenAI-compatible connection failed: ' . $e->getMessage(), false, $e);
        }

        if ($response->failed()) {
            throw new LlmException('OpenAI-compatible HTTP ' . $response->status(), $response->status() === 429);
        }

        return $this->parse($response->json('choices.0.message') ?? []);
    }

    private function toMessage(array $m): array
    {
        if ($m['role'] === 'tool') {
            return ['role' => 'tool', 'tool_call_id' => $m['tool_call_id'], 'content' => json_encode($m['content'], JSON_UNESCAPED_UNICODE)];
        }

        if ($m['role'] === 'assistant' && !empty($m['tool_calls'])) {
            return [
                'role' => 'assistant',
                'content' => null,
                'tool_calls' => array_map(fn (ToolCall $c) => [
                    'id' => $c->id,
                    'type' => 'function',
                    'function' => ['name' => $c->name, 'arguments' => json_encode($c->args ?: (object) [], JSON_UNESCAPED_UNICODE)],
                ], $m['tool_calls']),
            ];
        }

        return ['role' => $m['role'], 'content' => (string) $m['content']];
    }

    private function parse(array $message): LlmResponse
    {
        $calls = [];
        foreach ($message['tool_calls'] ?? [] as $i => $call) {
            // arguments hỏng JSON -> coi như không có tham số
            $args = json_decode((string) ($call['function']['arguments'] ?? ''), true);
            $calls[] = new ToolCall((string) ($call['id'] ?? 'call_' . $i), (string) ($call['function']['name'] ?? ''), is_array($args) ? $args : []);
        }

        $text = $message['content'] ?? null;

        return new LlmResponse(is_string($text) && $text !== '' ? $text : null, $calls);
    }
}
