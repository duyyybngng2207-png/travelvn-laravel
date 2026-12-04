<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\RateLimiter;

abstract class Controller
{
    /**
     * Chống spam theo IP (thay cho libraries/Rate_limiter.php của bản CI).
     * Trả NULL nếu còn trong giới hạn; vượt giới hạn thì trả sẵn JSON 429 kèm Retry-After.
     *
     * Ví dụ: if ($deny = $this->throttle('search_suggest', 30, 10)) { return $deny; }
     */
    protected function throttle(string $action, int $max, int $seconds, array $extra = []): ?JsonResponse
    {
        $key = $action . '|' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $retry = RateLimiter::availableIn($key);

            return response()->json(array_merge([
                'success' => false,
                'error' => 'too_many_requests',
                'message' => "Too many requests. Please wait {$retry} seconds and try again.",
                'retry_after' => $retry,
            ], $extra), 429, ['Retry-After' => $retry]);
        }

        RateLimiter::hit($key, $seconds);

        return null;
    }
}
