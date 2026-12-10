<?php

namespace App\Services\Chat;

/**
 * Giao tiếp chung với nhà cung cấp AI (Gemini, OpenAI, Ollama...).
 * ChatAssistant chỉ làm việc với interface này, nên đổi nhà cung cấp chỉ cần sửa .env.
 *
 * $messages: danh sách tin nhắn dạng trung gian, mỗi phần tử là 1 trong:
 *   ['role' => 'user',      'content' => string]
 *   ['role' => 'assistant', 'content' => string]                               câu trả lời chữ
 *   ['role' => 'assistant', 'content' => null, 'tool_calls' => ToolCall[]]     AI gọi công cụ
 *   ['role' => 'tool', 'tool_call_id' => string, 'name' => string, 'content' => array]  kết quả công cụ
 * $tools: [['name' => ..., 'description' => ..., 'parameters' => JSON Schema], ...]
 */
interface LlmClient
{
    /** @throws LlmException khi API lỗi, hết lượt hoặc mất kết nối */
    public function chat(string $system, array $messages, array $tools): LlmResponse;

    /** Đã đủ cấu hình (API key...) để gọi API chưa. */
    public function isConfigured(): bool;
}
