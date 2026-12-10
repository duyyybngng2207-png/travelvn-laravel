<?php

namespace App\Services\Chat;

/**
 * Một lần AI yêu cầu chạy công cụ, ví dụ search_hotels(country: "Vietnam").
 * $meta: dữ liệu riêng của nhà cung cấp cần gửi lại ở lượt sau (vd thoughtSignature của Gemini).
 */
final class ToolCall
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly array $args,
        public readonly array $meta = [],
    ) {}
}
