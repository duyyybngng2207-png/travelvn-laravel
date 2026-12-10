<?php

namespace App\Services\Chat;

use RuntimeException;
use Throwable;

/**
 * Lỗi khi gọi API AI. $rateLimited = true khi bị giới hạn lượt (HTTP 429, thường gặp ở gói miễn phí).
 */
class LlmException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $rateLimited = false, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
