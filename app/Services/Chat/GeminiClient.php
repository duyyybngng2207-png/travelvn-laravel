<?php

namespace App\Services\Chat;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Gọi Google Gemini qua REST API generateContent (không dùng SDK).
 * Đổi tin nhắn dạng trung gian (xem LlmClient) sang định dạng của Gemini:
 *   - role "assistant" -> "model"
 *   - AI gọi công cụ -> part "functionCall" (gửi kèm lại thoughtSignature, model Gemini mới bắt buộc)
 *   - kết quả công cụ -> part "functionResponse" trong tin nhắn role "user"
 */
class GeminiClient implements LlmClient
{
    public function isConfigured(): bool
    {
        return trim((string) config('chatbot.gemini.api_key')) !== '';
    }

    public function chat(string $system, array $messages, array $tools): LlmResponse
    {
        $body = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => $this->toContents($messages),
        ];
        if ($tools !== []) {
            $body['tools'] = [['functionDeclarations' => $tools]];
        }
        if (($level = trim((string) config('chatbot.gemini.thinking_level'))) !== '') {
            $body['generationConfig'] = ['thinkingConfig' => ['thinkingLevel' => $level]];
        }

        $url = rtrim(config('chatbot.gemini.base_url'), '/') . '/models/' . config('chatbot.gemini.model') . ':generateContent';

        try {
            $response = Http::timeout((int) config('chatbot.timeout'))
                ->withHeaders(['x-goog-api-key' => (string) config('chatbot.gemini.api_key')])
                ->post($url, $body);
        } catch (ConnectionException $e) {
            throw new LlmException('Gemini connection failed: ' . $e->getMessage(), false, $e);
        }

        if ($response->failed()) {
            throw new LlmException('Gemini HTTP ' . $response->status(), $response->status() === 429);
        }

        return $this->parse($response->json() ?? []);
    }

    /**
     * Danh sách tin nhắn -> "contents". Nhiều kết quả công cụ liền nhau (AI gọi nhiều công cụ cùng lúc)
     * phải gộp vào MỘT content, số functionResponse bằng số functionCall của lượt trước, nếu không Gemini báo lỗi.
     */
    private function toContents(array $messages): array
    {
        $contents = [];
        $lastWasTool = false;
        foreach ($messages as $m) {
            $content = $this->toContent($m);
            if ($m['role'] === 'tool' && $lastWasTool) {
                $contents[count($contents) - 1]['parts'][] = $content['parts'][0];
            } else {
                $contents[] = $content;
            }
            $lastWasTool = $m['role'] === 'tool';
        }

        return $contents;
    }

    /** Một tin nhắn dạng trung gian -> 1 phần tử "contents" của Gemini. */
    private function toContent(array $m): array
    {
        if ($m['role'] === 'tool') {
            return ['role' => 'user', 'parts' => [[
                'functionResponse' => ['name' => $m['name'], 'response' => $m['content']],
            ]]];
        }

        if ($m['role'] === 'assistant' && !empty($m['tool_calls'])) {
            $parts = [];
            foreach ($m['tool_calls'] as $call) {
                // args rỗng phải là object {} chứ không phải mảng [] trong JSON
                $part = ['functionCall' => ['name' => $call->name, 'args' => $call->args ?: (object) []]];
                if (isset($call->meta['thoughtSignature'])) {
                    $part['thoughtSignature'] = $call->meta['thoughtSignature'];
                }
                $parts[] = $part;
            }

            return ['role' => 'model', 'parts' => $parts];
        }

        return [
            'role' => $m['role'] === 'assistant' ? 'model' : 'user',
            'parts' => [['text' => (string) $m['content']]],
        ];
    }

    /** Đọc câu trả lời: gom chữ, và các functionCall thành ToolCall. */
    private function parse(array $json): LlmResponse
    {
        $parts = $json['candidates'][0]['content']['parts'] ?? [];
        $texts = [];
        $calls = [];

        foreach ($parts as $i => $part) {
            if (isset($part['functionCall'])) {
                $meta = isset($part['thoughtSignature']) ? ['thoughtSignature' => $part['thoughtSignature']] : [];
                $calls[] = new ToolCall('call_' . $i, (string) $part['functionCall']['name'], (array) ($part['functionCall']['args'] ?? []), $meta);
            } elseif (isset($part['text']) && empty($part['thought'])) {
                $texts[] = $part['text'];
            }
        }

        return new LlmResponse($texts !== [] ? implode('', $texts) : null, $calls);
    }
}
