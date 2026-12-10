<?php

namespace Tests\Feature\Chat;

use App\Models\Hotel;
use App\Services\Chat\ChatAssistant;
use App\Services\Chat\HotelTools;
use App\Services\Chat\LlmClient;
use App\Services\Chat\LlmResponse;
use App\Services\Chat\ToolCall;
use Tests\Concerns\CreatesTravelSchema;
use Tests\TestCase;

class ChatAssistantTest extends TestCase
{
    use CreatesTravelSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createTravelSchema();
    }

    /** Client AI giả: trả lần lượt các câu trả lời định sẵn (câu cuối lặp lại), ghi lại mỗi lần gọi. */
    private function fakeClient(array $responses): LlmClient
    {
        return new class($responses) implements LlmClient
        {
            public array $calls = [];

            public function __construct(private array $responses) {}

            public function chat(string $system, array $messages, array $tools): LlmResponse
            {
                $this->calls[] = ['system' => $system, 'messages' => $messages, 'tools' => $tools];

                return count($this->responses) > 1 ? array_shift($this->responses) : $this->responses[0];
            }

            public function isConfigured(): bool
            {
                return true;
            }
        };
    }

    private function search(array $args = []): LlmResponse
    {
        return new LlmResponse(null, [new ToolCall('c1', 'search_hotels', $args)]);
    }

    private function answer(array $data): LlmResponse
    {
        return new LlmResponse(json_encode($data));
    }

    public function test_runs_tool_then_returns_cards_from_database(): void
    {
        $hotel = $this->makeHotel(['name' => 'Son Tra Riverside', 'country' => 'Vietnam', 'city' => 'Da Nang', 'price' => 85, 'rating' => 4]);
        $client = $this->fakeClient([
            $this->search(['country' => 'Vietnam']),
            // AI ghi sai giá trong chữ: thẻ vẫn phải lấy giá từ database
            $this->answer(['reply' => 'Try these', 'hotel_ids' => [$hotel->id], 'reasons' => [(string) $hotel->id => 'Near the beach'], 'price' => 1]),
        ]);

        $result = (new ChatAssistant($client, new HotelTools))->reply('Vietnam please', []);

        $this->assertSame('Try these', $result->reply);
        $this->assertCount(1, $result->hotels);
        $card = $result->hotels[0];
        $this->assertSame($hotel->id, $card['id']);
        $this->assertSame('Son Tra Riverside', $card['name']);
        $this->assertSame('Da Nang', $card['city']);
        $this->assertSame(85, $card['price']);
        $this->assertSame(4, $card['stars']);
        $this->assertSame(hotel_url($hotel), $card['url']);
        $this->assertSame('Near the beach', $card['reason']);
        $this->assertNotSame('', $card['thumbnail']);

        $second = $client->calls[1]['messages'];
        $toolMessage = end($second);
        $this->assertSame('tool', $toolMessage['role']);
        $this->assertSame('search_hotels', $toolMessage['name']);
        $this->assertSame('Son Tra Riverside', $toolMessage['content']['hotels'][0]['name']);
    }

    public function test_hotel_ids_are_filtered_cast_and_capped(): void
    {
        $ids = [];
        for ($i = 1; $i <= 7; $i++) {
            $ids[] = $this->makeHotel(['name' => "H$i", 'rating' => 3])->id;
        }
        $client = $this->fakeClient([
            $this->search(),
            $this->answer(['reply' => 'ok', 'hotel_ids' => array_merge([(string) $ids[0], $ids[0], 99999], array_slice($ids, 1))]),
        ]);

        $result = (new ChatAssistant($client, new HotelTools))->reply('hi', []);

        $this->assertSame(array_slice($ids, 0, 5), array_column($result->hotels, 'id'));
    }

    public function test_ids_not_returned_by_tools_are_dropped(): void
    {
        $hotel = $this->makeHotel(['name' => 'Real']);
        $client = $this->fakeClient([$this->answer(['reply' => 'ok', 'hotel_ids' => [$hotel->id]])]);

        $result = (new ChatAssistant($client, new HotelTools))->reply('hi', []);

        $this->assertSame([], $result->hotels);
    }

    public function test_plain_text_answer_becomes_reply_without_cards(): void
    {
        $result = (new ChatAssistant($this->fakeClient([new LlmResponse('Sure! Where are you going?')]), new HotelTools))->reply('hi', []);
        $this->assertSame('Sure! Where are you going?', $result->reply);
        $this->assertSame([], $result->hotels);

        $fenced = new LlmResponse("Here you go:\n```json\n{\"reply\":\"Hi\",\"hotel_ids\":[]}\n```");
        $result = (new ChatAssistant($this->fakeClient([$fenced]), new HotelTools))->reply('hi', []);
        $this->assertSame('Hi', $result->reply);
    }

    public function test_empty_answer_falls_back_to_busy_message(): void
    {
        $result = (new ChatAssistant($this->fakeClient([new LlmResponse(null)]), new HotelTools))->reply('hi', []);

        $this->assertSame(ChatAssistant::BUSY_MESSAGE, $result->reply);
    }

    public function test_tool_loop_is_capped_then_forced_to_answer(): void
    {
        $client = $this->fakeClient([$this->search()]);

        (new ChatAssistant($client, new HotelTools))->reply('hi', []);

        $this->assertCount(4, $client->calls);
        $this->assertNotSame([], $client->calls[2]['tools']);
        $this->assertSame([], $client->calls[3]['tools']);
    }

    public function test_history_is_text_only_and_trimmed(): void
    {
        $history = [];
        for ($i = 0; $i < 10; $i++) {
            $history[] = ['role' => 'user', 'content' => "q$i"];
            $history[] = ['role' => 'assistant', 'content' => "a$i"];
        }
        $client = $this->fakeClient([$this->search(), $this->answer(['reply' => 'new answer', 'hotel_ids' => []])]);

        $result = (new ChatAssistant($client, new HotelTools))->reply('new question', $history);

        $this->assertCount(20, $result->history);
        $this->assertSame(['role' => 'user', 'content' => 'new question'], $result->history[18]);
        $this->assertSame(['role' => 'assistant', 'content' => 'new answer'], $result->history[19]);
        $this->assertSame([], array_filter($result->history, fn ($m) => $m['role'] === 'tool'));
        // Lần gọi đầu gửi kèm lịch sử cũ + câu hỏi mới
        $this->assertSame('q0', $client->calls[0]['messages'][0]['content']);
    }

    public function test_system_prompt_is_loaded_from_file(): void
    {
        $client = $this->fakeClient([new LlmResponse('hi')]);

        (new ChatAssistant($client, new HotelTools))->reply('hi', []);

        $this->assertStringContainsString('You are the TravelVN booking assistant', $client->calls[0]['system']);
        $this->assertSame(['search_hotels', 'list_destinations'], array_column($client->calls[0]['tools'], 'name'));
    }
}
