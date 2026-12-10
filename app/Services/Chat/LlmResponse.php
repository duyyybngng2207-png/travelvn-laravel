<?php

namespace App\Services\Chat;

/**
 * Kết quả 1 lần gọi AI: hoặc là chữ trả lời ($text), hoặc là các yêu cầu chạy công cụ ($toolCalls).
 */
final class LlmResponse
{
    /** @param ToolCall[] $toolCalls */
    public function __construct(
        public readonly ?string $text,
        public readonly array $toolCalls = [],
    ) {}

    public function hasToolCalls(): bool
    {
        return $this->toolCalls !== [];
    }
}
