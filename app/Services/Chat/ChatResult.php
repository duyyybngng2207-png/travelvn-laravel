<?php

namespace App\Services\Chat;

/**
 * Kết quả 1 lượt chat trả về controller.
 * $hotels: thẻ khách sạn [{id, name, city, price, stars, thumbnail, url, reason}], dữ liệu lấy từ database.
 * $history: lịch sử hội thoại (chỉ chữ user / assistant) để lưu lại vào session.
 */
final class ChatResult
{
    public function __construct(
        public readonly string $reply,
        public readonly array $hotels,
        public readonly array $history,
    ) {}
}
