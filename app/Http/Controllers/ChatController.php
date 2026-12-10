<?php

namespace App\Http\Controllers;

use App\Services\Chat\ChatAssistant;
use App\Services\Chat\LlmClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Chatbot gợi ý khách sạn (khung chat ở góc phải mọi trang khách, public/js/chatbot.js).
 *   POST /chat        {message} -> {reply, hotels: [thẻ khách sạn], configured}
 *   POST /chat/reset  xoá lịch sử hội thoại (nút "New chat")
 * Lịch sử hội thoại lưu trong session (chatbot.history), không lưu database.
 * Lỗi AI (hết lượt, mất mạng...) không bao giờ trả 500: luôn trả câu "thử lại sau" và ghi log.
 */
class ChatController extends Controller
{
    public function send(Request $request, LlmClient $client, ChatAssistant $assistant): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:' . (int) config('chatbot.max_message_length')],
        ]);

        // Chưa có API key -> báo luôn, không gọi API
        if (!$client->isConfigured()) {
            return response()->json(['reply' => ChatAssistant::NOT_CONFIGURED_MESSAGE, 'hotels' => [], 'configured' => false]);
        }

        try {
            $result = $assistant->reply($data['message'], (array) $request->session()->get('chatbot.history', []));
        } catch (Throwable $e) {
            // Chỉ ghi thông điệp lỗi (không có API key trong đó)
            Log::warning('Chatbot error: ' . $e->getMessage());

            return response()->json(['reply' => ChatAssistant::BUSY_MESSAGE, 'hotels' => [], 'configured' => true]);
        }

        $request->session()->put('chatbot.history', $result->history);

        return response()->json(['reply' => $result->reply, 'hotels' => $result->hotels, 'configured' => true]);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget('chatbot.history');

        return response()->json(['ok' => true]);
    }
}
