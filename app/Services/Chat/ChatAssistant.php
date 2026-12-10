<?php

namespace App\Services\Chat;

use App\Models\Hotel;
use Illuminate\Support\Str;

/**
 * "Bộ não" của chatbot gợi ý khách sạn.
 * 1 tin nhắn của khách chạy như sau:
 *   1. Gửi lịch sử + tin nhắn mới + system prompt + khai báo công cụ cho AI
 *   2. AI muốn dữ liệu -> gọi công cụ (search_hotels / list_destinations) -> server truy vấn DB, gửi kết quả lại
 *      (tối đa max_tool_rounds vòng; quá thì gọi thêm 1 lần không kèm công cụ để buộc AI trả lời)
 *   3. AI trả JSON {reply, hotel_ids, reasons}
 *   4. Chống bịa: chỉ giữ hotel_ids mà công cụ đã thực sự trả về; tên, giá, sao, ảnh trên thẻ lấy từ DB
 */
class ChatAssistant
{
    public const BUSY_MESSAGE = 'The assistant is busy right now. Please try again in a minute.';
    public const NOT_CONFIGURED_MESSAGE = 'The chatbot is not configured yet. Please add an API key to .env.';

    private const MAX_CARDS = 5;
    private const MAX_REASON_LENGTH = 200;

    public function __construct(private LlmClient $client, private HotelTools $tools) {}

    /** @throws LlmException */
    public function reply(string $message, array $history): ChatResult
    {
        $system = (string) file_get_contents(resource_path('prompts/chatbot_system.txt'));
        $messages = array_merge($history, [['role' => 'user', 'content' => $message]]);
        $allowedIds = [];  // id khách sạn công cụ đã trả về trong lượt này

        $response = null;
        for ($round = 0; $round <= (int) config('chatbot.max_tool_rounds'); $round++) {
            $isLastRound = $round === (int) config('chatbot.max_tool_rounds');
            $response = $this->client->chat($system, $messages, $isLastRound ? [] : $this->tools->definitions());

            if (!$response->hasToolCalls() || $isLastRound) {
                break;
            }

            $messages[] = ['role' => 'assistant', 'content' => null, 'tool_calls' => $response->toolCalls];
            foreach ($response->toolCalls as $call) {
                $result = $this->tools->run($call->name, $call->args);
                foreach ($result['hotels'] ?? [] as $hotel) {
                    $allowedIds[$hotel['id']] = true;
                }
                $messages[] = ['role' => 'tool', 'tool_call_id' => $call->id, 'name' => $call->name, 'content' => $result];
            }
        }

        $answer = $this->parseAnswer((string) $response?->text);
        $reply = trim($answer['reply']) !== '' ? trim($answer['reply']) : self::BUSY_MESSAGE;

        $history[] = ['role' => 'user', 'content' => $message];
        $history[] = ['role' => 'assistant', 'content' => $reply];
        $history = array_slice($history, -(int) config('chatbot.history_messages'));

        return new ChatResult($reply, $this->cards($answer['hotel_ids'], $answer['reasons'], $allowedIds), $history);
    }

    /**
     * Đọc câu trả lời cuối của AI. Chấp nhận JSON nằm trong ```json ... ``` hoặc có chữ xung quanh.
     * Không đọc được JSON -> cả đoạn chữ là câu trả lời, không có thẻ khách sạn.
     *
     * @return array{reply: string, hotel_ids: array, reasons: array}
     */
    private function parseAnswer(string $text): array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end > $start) {
            $data = json_decode(substr($text, $start, $end - $start + 1), true);
            if (is_array($data) && isset($data['reply']) && is_string($data['reply'])) {
                return [
                    'reply' => $data['reply'],
                    'hotel_ids' => is_array($data['hotel_ids'] ?? null) ? $data['hotel_ids'] : [],
                    'reasons' => is_array($data['reasons'] ?? null) ? $data['reasons'] : [],
                ];
            }
        }

        return ['reply' => $text, 'hotel_ids' => [], 'reasons' => []];
    }

    /** Thẻ khách sạn: id hợp lệ (đã qua công cụ), không trùng, đúng thứ tự AI đưa, tối đa 5. */
    private function cards(array $ids, array $reasons, array $allowedIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map(fn ($id) => is_numeric($id) ? (int) $id : 0, $ids),
            fn (int $id) => isset($allowedIds[$id]),
        )));
        $ids = array_slice($ids, 0, self::MAX_CARDS);
        if ($ids === []) {
            return [];
        }

        $hotels = Hotel::with('place')->whereIn('id', $ids)->get()->keyBy('id');

        $cards = [];
        foreach ($ids as $id) {
            $hotel = $hotels->get($id);
            if (!$hotel) {
                continue;
            }
            $cards[] = [
                'id' => (int) $hotel->id,
                'name' => $hotel->name,
                'city' => (string) $hotel->place?->name,
                'price' => (int) $hotel->price,
                'stars' => $hotel->rating !== null ? (int) $hotel->rating : null,
                'thumbnail' => hotel_image_url($hotel),
                'url' => hotel_url($hotel),
                'reason' => Str::limit(trim((string) ($reasons[(string) $id] ?? '')), self::MAX_REASON_LENGTH),
            ];
        }

        return $cards;
    }
}
