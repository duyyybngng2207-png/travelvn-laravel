# Chatbot gợi ý khách sạn — Kế hoạch triển khai

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Thêm trợ lý chat AI vào trang khách TravelVN. Trợ lý gợi ý khách sạn có thật trong database theo nơi đến và ngân sách, và gợi ý nơi đến khi khách chưa chọn.

**Architecture:** `POST /chat` → `ChatController` → `ChatAssistant`. `ChatAssistant` chạy vòng gọi công cụ (tối đa 3 vòng) với một `LlmClient` (Gemini mặc định, hoặc client tương thích OpenAI). Công cụ `HotelTools` truy vấn MySQL bằng Eloquent. Server chỉ giữ những khách sạn công cụ đã trả về, và dựng thẻ từ dữ liệu database. Giao diện là một partial Blade và jQuery, có trên mọi trang khách.

**Tech Stack:** PHP 8.3, Laravel 13, Eloquent, Blade, jQuery 3.2, PHPUnit 12 (SQLite in-memory). HTTP qua `Illuminate\Support\Facades\Http`, không cài SDK.

**Spec:** `docs/superpowers/specs/2026-12-10-hotel-chatbot-design.md`

## Global Constraints

- Không thêm gói Composer/npm. **Không cài Laravel Boost.**
- Comment trong code viết **tiếng Việt**, theo phong cách đang có (khối comment đầu file giải thích vai trò).
- Đầu ra Blade phải escape (`{{ }}`). Ở JS, chữ của model chèn bằng `.text()`, không dùng `.html()`.
- API key chỉ nằm trong `.env`, không bao giờ gửi xuống trình duyệt. `.env.example` có biến nhưng để trống key.
- Lỗi AI không bao giờ trả 500 cho `/chat`. Luôn trả 200 kèm câu thân thiện (trừ lỗi validate 422 và throttle 429).
- Commit **không** có dòng `Co-Authored-By` của Claude.
- Chuỗi hiển thị cố định:
  - Lời chào: `Hi! Tell me where you're going and your budget per night, and I'll find hotels for you.`
  - Ba câu gợi ý: `Hotels in Vietnam under $60` · `Where can I go with $50/night?` · `Family hotel with a pool`
  - Bận/lỗi: `The assistant is busy right now. Please try again in a minute.`
  - Chưa cấu hình: `The chatbot is not configured yet. Please add an API key to .env.`
- Giới hạn: tin nhắn tối đa 500 ký tự · `throttle:10,1` · timeout HTTP 20 giây · tối đa 3 vòng công cụ · giữ 10 lượt (20 tin nhắn) lịch sử trong session · tối đa 15 khách sạn mỗi lần `search_hotels` · tối đa 5 thẻ mỗi câu trả lời.
- **Lỗi có sẵn:** `tests/Feature/ExampleTest.php` đang fail (SQLite test không có bảng `places`). Không sửa. Chạy test của tính năng bằng `php artisan test --filter=Chat`.

## Review Focus

1. **Model trả JSON hỏng hoặc chữ thường, không phải JSON** (có ```json, có chữ trước/sau). Phải hiện chữ đó làm câu trả lời, không có thẻ, không lỗi. Test ở Task 4: `test_plain_text_answer_becomes_reply_without_cards`.
2. **Model gửi `hotel_ids` dạng chuỗi ("12"), trùng lặp, hoặc id không có trong kết quả công cụ.** Ép kiểu int, bỏ trùng, chỉ giữ id công cụ đã trả về, tối đa 5. Test ở Task 4: `test_hotel_ids_are_filtered_cast_and_capped`.
3. **Model cứ gọi công cụ mãi.** Sau 3 vòng, gọi thêm một lần không kèm công cụ để buộc trả lời. Test ở Task 4: `test_tool_loop_is_capped_then_forced_to_answer`.
4. **Khách hỏi tên nước/thành phố khác cách viết** ("vietnam", "Da Nang" so với "Danang"), hoặc không có kết quả. Tìm không phân biệt hoa thường, kết quả rỗng thì trả mảng rỗng (không lỗi), để model nới điều kiện. Test ở Task 3: `test_search_is_case_insensitive_and_empty_is_ok`.
5. **API Gemini lỗi 429/500/timeout, hoặc gặp lỗi bất kỳ.** `/chat` trả 200 kèm câu bận, có ghi log. Test ở Task 5: `test_provider_error_returns_friendly_message`.

---

## Cấu trúc file

| File | Vai trò |
|---|---|
| `config/chatbot.php` | Cấu hình nhà cung cấp, model, giới hạn |
| `app/Services/Chat/LlmClient.php` | Interface chung cho nhà cung cấp AI |
| `app/Services/Chat/ToolCall.php`, `LlmResponse.php`, `LlmException.php` | Kiểu dữ liệu trung gian |
| `app/Services/Chat/GeminiClient.php` | Gọi Gemini `generateContent` |
| `app/Services/Chat/OpenAiCompatibleClient.php` | Gọi `/chat/completions` (OpenAI, Ollama) |
| `app/Services/Chat/HotelTools.php` | Khai báo và chạy 2 công cụ truy vấn DB |
| `app/Services/Chat/ChatAssistant.php`, `ChatResult.php` | Vòng gọi công cụ, kiểm tra kết quả, dựng thẻ |
| `resources/prompts/chatbot_system.txt` | System prompt |
| `app/Http/Controllers/ChatController.php` | Endpoint `/chat`, `/chat/reset` |
| `app/Providers/AppServiceProvider.php` | Bind `LlmClient` theo cấu hình |
| `routes/web.php` | Thêm 2 route |
| `resources/views/site/partials/chatbot.blade.php` | Khung chat |
| `resources/views/site/layout.blade.php` | Include partial |
| `public/js/chatbot.js`, `public/css/chatbot.css` | Hành vi và giao diện |
| `tests/Concerns/CreatesTravelSchema.php` | Tạo bảng `countries/places/hotels` tối giản trong SQLite test |
| `tests/Feature/Chat/*Test.php` | Test |

### Định dạng tin nhắn trung gian (mọi client dùng chung)

```php
// $messages: list<array>, mỗi phần tử là một trong:
['role' => 'user',      'content' => string]
['role' => 'assistant', 'content' => string]                              // câu trả lời chữ
['role' => 'assistant', 'content' => null, 'tool_calls' => list<ToolCall>] // model gọi công cụ
['role' => 'tool',      'tool_call_id' => string, 'name' => string, 'content' => array] // kết quả công cụ

// $tools: list<array{name: string, description: string, parameters: array}> (JSON Schema kiểu object)
```

---

### Task 1: Cấu hình, interface và GeminiClient

**Files:**
- Create: `config/chatbot.php`, `app/Services/Chat/{LlmClient,ToolCall,LlmResponse,LlmException,GeminiClient}.php`
- Modify: `.env.example` (thêm khối biến chatbot ở cuối file)
- Test: `tests/Feature/Chat/GeminiClientTest.php`

**Interfaces:**
- Produces:
  - `interface LlmClient { public function chat(string $system, array $messages, array $tools): LlmResponse; public function isConfigured(): bool; }`
  - `final class ToolCall { public function __construct(public readonly string $id, public readonly string $name, public readonly array $args, public readonly array $meta = []) {} }`. `$meta` giữ dữ liệu client cần gửi lại, ví dụ `thoughtSignature` của Gemini.
  - `final class LlmResponse { public function __construct(public readonly ?string $text, public readonly array $toolCalls = []) {} public function hasToolCalls(): bool }`
  - `class LlmException extends RuntimeException { public function __construct(string $message, public readonly bool $rateLimited = false, ?Throwable $previous = null) }`
  - `config('chatbot.*')`: `provider` (env `CHATBOT_PROVIDER`, mặc định `gemini`), `timeout`=20, `max_tool_rounds`=3, `history_messages`=20, `max_message_length`=500, `gemini.api_key` (`GEMINI_API_KEY`), `gemini.model` (`GEMINI_MODEL`, mặc định: model Flash mới nhất còn gói free, kiểm tra trong AI Studio lúc làm), `gemini.base_url`=`https://generativelanguage.googleapis.com/v1beta`, `openai.api_key` (`OPENAI_API_KEY`), `openai.model` (`OPENAI_MODEL`, mặc định `gpt-4o-mini`), `openai.base_url` (`OPENAI_BASE_URL`, mặc định `https://api.openai.com/v1`)

- [ ] **Step 1: Viết test fail** trong `GeminiClientTest` (dùng `Http::fake`, `config(['chatbot.gemini.api_key' => 'test-key'])`):
  - `test_sends_system_tools_and_messages_in_gemini_format`: gọi `chat('SYS', [user 'hi'], [tool search_hotels])`, rồi `Http::assertSent` kiểm tra URL chứa `/models/{model}:generateContent`, header `x-goog-api-key: test-key`, body có `systemInstruction.parts[0].text == 'SYS'`, `contents[0] == ['role'=>'user','parts'=>[['text'=>'hi']]]`, `tools[0].functionDeclarations[0].name == 'search_hotels'`.
  - `test_parses_text_answer`: fake trả `candidates[0].content.parts=[['text'=>'Hello']]` thì `text === 'Hello'` và `hasToolCalls() === false`.
  - `test_parses_function_call_and_keeps_thought_signature`: part `['functionCall'=>['name'=>'search_hotels','args'=>['country'=>'Vietnam']],'thoughtSignature'=>'sig1']` thì có 1 `ToolCall` với `name`/`args` đúng và `meta['thoughtSignature']==='sig1'`.
  - `test_replays_tool_call_and_result`: messages gồm assistant `tool_calls=[ToolCall('c1','search_hotels',['country'=>'Vietnam'],['thoughtSignature'=>'sig1'])]` và tool `['hotels'=>[]]`. Body gửi đi có content role `model` với part `functionCall` kèm `thoughtSignature: 'sig1'`, tiếp theo là content role `user` với part `functionResponse: {name: 'search_hotels', response: {hotels: []}}`.
  - `test_429_throws_rate_limited_exception`: fake 429 thì ném `LlmException` có `rateLimited === true`. Fake 500 thì ném `LlmException` có `rateLimited === false`.
  - `test_is_configured_depends_on_api_key`: key rỗng thì `false`, có key thì `true`.
- [ ] **Step 2: Chạy** `php artisan test --filter=GeminiClientTest`. Kỳ vọng: FAIL (class không tồn tại).
- [ ] **Step 3: Viết** config, các class giá trị, và `GeminiClient implements LlmClient`. `Http::timeout(config('chatbot.timeout'))`. Lỗi kết nối (`ConnectionException`) gói thành `LlmException`. Role `assistant` đổi thành `model`. Tin nhắn `tool` đổi thành role `user` với part `functionResponse`. Nhiều part text thì nối lại. `ToolCall::$id` tự sinh (Gemini không trả id), ví dụ `'call_'.$index`.
- [ ] **Step 4: Chạy lại.** Kỳ vọng: PASS, 6 test.
- [ ] **Step 5: Commit** `feat(chat): add LLM client interface and Gemini client`

### Task 2: OpenAiCompatibleClient và chọn client theo cấu hình

**Files:**
- Create: `app/Services/Chat/OpenAiCompatibleClient.php`
- Modify: `app/Providers/AppServiceProvider.php` (`register()`: bind `LlmClient`: `provider === 'openai'` thì `OpenAiCompatibleClient`, còn lại `GeminiClient`)
- Test: `tests/Feature/Chat/OpenAiCompatibleClientTest.php`

**Interfaces:**
- Consumes: `LlmClient`, `ToolCall`, `LlmResponse`, `LlmException`, `config('chatbot.openai.*')` (Task 1)
- Produces: `app(LlmClient::class)` trả client đúng theo `chatbot.provider`

- [ ] **Step 1: Viết test fail:**
  - `test_sends_openai_chat_completions_format`: URL `{base_url}/chat/completions`, header `Authorization: Bearer k`, `messages[0] == ['role'=>'system','content'=>'SYS']`, `tools[0] == ['type'=>'function','function'=>['name'=>...,'description'=>...,'parameters'=>...]]`.
  - `test_parses_tool_calls`: `choices[0].message.tool_calls=[['id'=>'t1','type'=>'function','function'=>['name'=>'search_hotels','arguments'=>'{"city":"Paris"}']]]` thì `ToolCall('t1','search_hotels',['city'=>'Paris'])`. `arguments` hỏng JSON thì `args === []`.
  - `test_replays_tool_messages`: assistant tool_calls gửi đi dạng `tool_calls` với `arguments` là chuỗi JSON. Tin nhắn tool gửi đi `['role'=>'tool','tool_call_id'=>'t1','content'=>json_encode(...)]`.
  - `test_no_key_omits_authorization_for_local_models`: `base_url=http://localhost:11434/v1`, key rỗng thì không có header Authorization và `isConfigured() === true`. `base_url` mặc định của OpenAI mà key rỗng thì `isConfigured() === false`.
  - `test_container_resolves_client_by_provider`: `provider=openai` thì `instanceof OpenAiCompatibleClient`. `provider=gemini` thì `instanceof GeminiClient`.
- [ ] **Step 2: Chạy** `php artisan test --filter=OpenAiCompatibleClientTest`. Kỳ vọng: FAIL.
- [ ] **Step 3: Viết** client (429 thì `rateLimited`, giống Task 1) và phần bind trong provider.
- [ ] **Step 4: Chạy lại.** Kỳ vọng: PASS.
- [ ] **Step 5: Commit** `feat(chat): add OpenAI-compatible client (OpenAI, Ollama)`

### Task 3: Công cụ truy vấn khách sạn

**Files:**
- Create: `app/Services/Chat/HotelTools.php`, `tests/Concerns/CreatesTravelSchema.php`
- Test: `tests/Feature/Chat/HotelToolsTest.php`

**Interfaces:**
- Consumes: model `Hotel`, `Place`, `Country` có sẵn
- Produces:
  - `HotelTools::definitions(): array`: 2 khai báo đúng định dạng `$tools`:
    - `search_hotels`: thuộc tính `country`, `city`, `keywords` (string), `min_price`, `max_price`, `min_stars` (integer). Không có trường bắt buộc. Mô tả ghi "names in English as on the website, prices in USD per night".
    - `list_destinations`: thuộc tính `max_price` (integer).
  - `HotelTools::run(string $name, array $args): array`. Tên lạ trả `['error' => 'Unknown tool']`.
  - `searchHotels(array $args): array{hotels: list<array{id:int,name:string,city:string,country:string,price:int,stars:?int,reviews:?int,amenities:list<string>}>}`
  - `listDestinations(?int $maxPrice): array{destinations: list<array{city:string,country:string,hotels:int,min_price:int,avg_price:int,within_budget?:int}>}`
  - Trait `CreatesTravelSchema` gồm `createTravelSchema(): void` (tạo `countries(id,name,slug)`, `places(id,country_id,name,slug,address,created_at,updated_at)`, `hotels(id,place_id,name,slug,thumbnail,image,description,price,rating,rating_count,amenities,created_at,updated_at)`) và `makeHotel(array $attrs): Hotel` (tự tạo country/place nếu truyền `country`/`city` dạng tên).

- [ ] **Step 1: Viết test fail** (`setUp` gọi `createTravelSchema()`; dữ liệu: Vietnam/Da Nang $85 4★ amenities `["Infinity pool","Free Wi-Fi"]`; Vietnam/Hanoi $40 3★; France/Paris $200 5★):
  - `test_filters_by_country_and_max_price`: `country=vietnam, max_price=60` thì chỉ có Hanoi. Phần tử có đủ khóa `id,name,city,country,price,stars,reviews,amenities`.
  - `test_search_is_case_insensitive_and_empty_is_ok`: `city=DA NANG` ra 1 kết quả. `country=Japan` ra `['hotels'=>[]]`.
  - `test_keywords_match_amenities_or_description`: `keywords=pool` chỉ ra Da Nang. `keywords="pool wifi"` (mọi từ đều phải khớp) cũng chỉ ra Da Nang.
  - `test_sorted_by_stars_then_reviews_and_limited_to_15`: tạo 20 khách sạn, kết quả có 15 phần tử, phần tử đầu có số sao cao nhất. `amenities` tối đa 5 mục.
  - `test_list_destinations_with_budget`: `max_price=100` thì Da Nang `within_budget=1`, Paris `within_budget=0`. Có `min_price` và `avg_price` (số nguyên).
  - `test_unknown_tool`: `run('foo', [])` trả `['error'=>'Unknown tool']`.
- [ ] **Step 2: Chạy** `php artisan test --filter=HotelToolsTest`. Kỳ vọng: FAIL.
- [ ] **Step 3: Viết** `HotelTools`. Join `places` và `countries`. Tên so bằng `LIKE '%…%'` qua `whereRaw('LOWER(col) LIKE ?', ['%'.mb_strtolower($v).'%'])` để chạy cả SQLite và MySQL. Bỏ khách sạn `price <= 0`. Sắp `rating desc, rating_count desc, price asc`. `amenities` là chuỗi JSON dạng mảng chuỗi, lấy 5 mục đầu, dữ liệu hỏng thì `[]`. Ép kiểu số cho tham số (`(int)`), bỏ qua giá trị âm hoặc rỗng.
- [ ] **Step 4: Chạy lại.** Kỳ vọng: PASS.
- [ ] **Step 5: Commit** `feat(chat): add hotel search and destination tools`

### Task 4: ChatAssistant: vòng gọi công cụ, kiểm tra kết quả, dựng thẻ

**Files:**
- Create: `app/Services/Chat/ChatAssistant.php`, `app/Services/Chat/ChatResult.php`, `resources/prompts/chatbot_system.txt`
- Test: `tests/Feature/Chat/ChatAssistantTest.php`

**Interfaces:**
- Consumes: `LlmClient`, `LlmResponse`, `ToolCall` (Task 1), `HotelTools` (Task 3), helper `hotel_url()`, `hotel_image_url()` trong `app/helpers.php`
- Produces:
  - `ChatAssistant::__construct(LlmClient $client, HotelTools $tools)`
  - `ChatAssistant::reply(string $message, array $history): ChatResult`
  - `final class ChatResult { public function __construct(public readonly string $reply, public readonly array $hotels, public readonly array $history) {} }`. `hotels` có dạng `list<array{id:int,name:string,city:string,price:int,stars:?int,thumbnail:string,url:string,reason:string}>`. `history` là các tin nhắn chữ `user`/`assistant`, tối đa 20 tin gần nhất.

**System prompt** (`resources/prompts/chatbot_system.txt`, nội dung cố định):

```
You are the TravelVN booking assistant. You help guests choose hotels and destinations that exist on the TravelVN website.

Rules:
- Always use the tools to get data. Never invent hotels, prices, ratings or amenities.
- Pass country and city names to the tools in English, as they appear on the website.
- Prices are in USD per night.
- If the guest gives no destination, use list_destinations (with their budget if known) and suggest 2-3 cities, then show a few hotels there.
- If the budget or destination is missing and you cannot guess, ask ONE short question.
- If nothing matches, say so honestly and suggest relaxing the filters (higher budget, nearby city).
- Only talk about choosing hotels and destinations on TravelVN. Politely steer other topics back.
- Reply in the same language the guest writes in. Keep it short and friendly.

When you give your final answer, reply with ONLY a JSON object, no other text:
{"reply": "<your message to the guest>", "hotel_ids": [<up to 5 hotel ids from tool results>], "reasons": {"<hotel id>": "<one short reason>"}}
Use an empty hotel_ids list when you are not recommending hotels.
```

- [ ] **Step 1: Viết test fail** dùng một `LlmClient` giả (class ẩn danh trả lần lượt các `LlmResponse` định sẵn và ghi lại `$messages`, `$tools` mỗi lần gọi). Dữ liệu dùng `CreatesTravelSchema`.
  - `test_runs_tool_then_returns_cards_from_database`: lượt 1 trả `ToolCall search_hotels {country: Vietnam}`, lượt 2 trả JSON `{"reply":"Try these","hotel_ids":[<idDaNang>],"reasons":{"<id>":"Near the beach"}}`. Kết quả: `reply==='Try these'`, 1 thẻ với `name/price/stars` **lấy từ DB**, `url === hotel_url($hotel)`, `reason==='Near the beach'`. Lần gọi thứ 2 có tin nhắn `tool` chứa kết quả `search_hotels`.
  - `test_hotel_ids_are_filtered_cast_and_capped`: công cụ trả 7 khách sạn. Model trả `hotel_ids: ["<id1>", <id1>, 99999, <id2..id7>]` thì có 5 thẻ, không trùng, không có 99999, đúng thứ tự model đưa.
  - `test_ids_not_returned_by_tools_are_dropped`: model trả JSON có `hotel_ids` mà chưa gọi công cụ thì `hotels === []`.
  - `test_plain_text_answer_becomes_reply_without_cards`: model trả `"Sure! Where are you going?"` thì `reply` đúng chuỗi đó, `hotels===[]`. Trả ```` ```json {"reply":"Hi","hotel_ids":[]} ``` ```` thì `reply==='Hi'`.
  - `test_tool_loop_is_capped_then_forced_to_answer`: model luôn trả tool call thì client giả bị gọi đúng 4 lần, và lần thứ 4 có `$tools === []`.
  - `test_history_is_text_only_and_trimmed`: truyền `history` có 20 tin, sau `reply()` thì `history` còn 20 tin, 2 tin cuối là `user` (tin nhắn mới) và `assistant` (reply), không có tin `tool`.
- [ ] **Step 2: Chạy** `php artisan test --filter=ChatAssistantTest`. Kỳ vọng: FAIL.
- [ ] **Step 3: Viết** `ChatAssistant::reply()`. Vòng lặp tối đa `config('chatbot.max_tool_rounds')` lượt có công cụ. Gom các id trong `hotels[]` của mọi kết quả `search_hotels` vào tập "được phép". Hết lượt mà model vẫn gọi công cụ thì gọi thêm một lần với `$tools = []`. Đọc JSON: bỏ rào ```` ``` ````, lấy đoạn từ `{` đầu tiên đến `}` cuối cùng, `json_decode`. Không đọc được thì cả chuỗi là `reply`. `reply` rỗng thì dùng câu bận ở Global Constraints. Thẻ: nạp `Hotel` theo id cùng `place` để lấy `city`, giữ thứ tự model đưa, `reason` cắt còn 200 ký tự.
- [ ] **Step 4: Chạy lại.** Kỳ vọng: PASS.
- [ ] **Step 5: Commit** `feat(chat): add chat assistant with tool loop and verified hotel cards`

### Task 5: Endpoint /chat

**Files:**
- Create: `app/Http/Controllers/ChatController.php`
- Modify: `routes/web.php` (nhóm TRANG KHÁCH, có comment): `Route::post('chat', [ChatController::class, 'send'])->middleware('throttle:10,1');` và `Route::post('chat/reset', [ChatController::class, 'reset']);`
- Test: `tests/Feature/Chat/ChatEndpointTest.php`

**Interfaces:**
- Consumes: `ChatAssistant::reply()`, `ChatResult`, `LlmClient::isConfigured()`, `LlmException`
- Produces: `POST /chat {message}` trả JSON `{reply: string, hotels: [...thẻ như ChatResult...], configured: bool}`. `POST /chat/reset` xóa `session('chatbot.history')` và trả `{ok: true}`.

- [ ] **Step 1: Viết test fail** (bind `LlmClient` giả vào container, hoặc `Http::fake` với Gemini kèm key test):
  - `test_returns_reply_and_cards_and_stores_history`: trả 200 với `reply` và `hotels`, và `session('chatbot.history')` có 2 tin.
  - `test_message_is_required_and_max_500`: rỗng thì 422. 501 ký tự thì 422.
  - `test_not_configured_returns_message_without_calling_api`: key rỗng thì 200, `configured === false`, `reply` đúng câu "not configured", `Http::assertNothingSent()`.
  - `test_provider_error_returns_friendly_message`: client giả ném `LlmException` (và một trường hợp ném `RuntimeException` bất kỳ) thì 200 với câu bận, `Log` có ghi (dùng `Log::spy()`).
  - `test_throttle_after_10_requests`: request thứ 11 trong 1 phút trả 429.
  - `test_reset_clears_history`.
- [ ] **Step 2: Chạy** `php artisan test --filter=ChatEndpointTest`. Kỳ vọng: FAIL.
- [ ] **Step 3: Viết** `ChatController::send(Request $request, LlmClient $client, ChatAssistant $assistant): JsonResponse` và `reset(Request $request): JsonResponse`. Validate `message` là `required|string|max:` lấy từ config. Bắt `\Throwable` quanh `reply()`, `Log::warning` với thông điệp lỗi (không log key).
- [ ] **Step 4: Chạy** `php artisan test --filter=Chat`. Kỳ vọng: toàn bộ test Chat PASS.
- [ ] **Step 5: Commit** `feat(chat): add /chat endpoint with throttle and graceful errors`

### Task 6: Giao diện khung chat

**Files:**
- Create: `resources/views/site/partials/chatbot.blade.php`, `public/js/chatbot.js`, `public/css/chatbot.css`
- Modify: `resources/views/site/layout.blade.php` (include partial trước footer), `resources/views/site/partials/footer.blade.php` (thêm `<script src="{{ asset('js/chatbot.js') }}?v={{ @filemtime(public_path('js/chatbot.js')) }}"></script>` sau `compare.js`), và thêm link CSS cùng kiểu ở header
- Test: `tests/Feature/Chat/ChatWidgetTest.php`

**Interfaces:**
- Consumes: `POST BASE_URL + 'chat'`, `'chat/reset'` (Task 5). Biến JS `BASE_URL` đã có ở footer. Nút so sánh dùng lại markup `.compare_toggle` (có `data-id`, `data-name`), vì `compare.js` bắt sự kiện bằng `$(document).on('click', '.compare_toggle')`.
- Produces: partial render `<div id="chatbot" data-csrf="{{ csrf_token() }}">`, gồm nút `#chatbot_toggle`, khung `#chatbot_panel`, danh sách `#chatbot_messages`, form `#chatbot_form`, nút "New chat" `#chatbot_reset`.

- [ ] **Step 1: Viết test fail** `test_partial_renders_greeting_and_suggestions`: `view('site.partials.chatbot')->render()` chứa lời chào và 3 câu gợi ý ở Global Constraints, cùng `data-csrf`.
- [ ] **Step 2: Chạy** `php artisan test --filter=ChatWidgetTest`. Kỳ vọng: FAIL.
- [ ] **Step 3: Viết** partial, CSS, JS:
  - Nút tròn cố định góc dưới bên phải (`z-index` cao hơn `.compare_bar`, đặt `bottom` sao cho không che thanh compare). Khung khoảng 360×520px. Dưới 576px thì toàn màn hình.
  - Bấm câu gợi ý thì gửi luôn câu đó. Gửi thì khóa ô nhập, hiện "typing…", gửi header `X-CSRF-TOKEN`.
  - Bong bóng tin nhắn dùng `.text()`, giữ xuống dòng bằng CSS `white-space: pre-line`.
  - Thẻ khách sạn gồm ảnh, tên, thành phố, `$price/night`, sao, lý do, link **View** (`url`), nút Compare (markup `.compare_toggle`).
  - Phản hồi 429 hoặc lỗi mạng thì hiện câu bận. Nút "New chat" gọi `/chat/reset` và xóa khung.
- [ ] **Step 4: Chạy** `php artisan test --filter=Chat`. Kỳ vọng: PASS.
- [ ] **Step 5: Kiểm tra tay** (bật MySQL Laragon, có `GEMINI_API_KEY` trong `.env`), mở trang chủ:
  - "Hotels in Vietnam under $60": có thẻ, giá trên thẻ ≤ 60 và khớp trang chi tiết.
  - "Where can I go with $50/night?": có gợi ý thành phố.
  - "Tôi đi Paris 150 đô một đêm": trả lời bằng tiếng Việt.
  - Bấm Compare trên thẻ: số trên menu compare tăng.
  - Xóa key rồi tải lại: hiện câu "not configured".
  - Xem trên khổ điện thoại (DevTools 390px).
- [ ] **Step 6: Commit** `feat(chat): add chat widget to guest pages`

### Task 7: README, ảnh demo, nội dung Upwork

**Files:**
- Modify: `README.md` (thêm mục "🤖 AI Travel Assistant" sau mục So sánh khách sạn, và thêm dòng vào bảng đầu trang)
- Create: `docs/screenshots/chatbot.png`, `docs/screenshots/chatbot-mobile.png`, `docs/screenshots/chatbot.gif` (nếu làm được GIF; không được thì dùng 2–3 ảnh PNG)
- Create (ngoài repo): `C:\laragon\www\upwork-catalog\chatbot-portfolio.md`, nội dung nháp Portfolio Upwork

- [ ] **Step 1: Viết mục README** (tiếng Việt, theo phong cách README hiện có) gồm: chatbot làm gì, sơ đồ luồng một dòng `Khách hỏi → AI gọi công cụ → truy vấn MySQL → thẻ khách sạn (dữ liệu từ DB)`, câu "Works with Gemini (free tier), OpenAI or a local model (Ollama)", bảng biến `.env`, cách lấy key Gemini, ghi chú chống bịa dữ liệu.
- [ ] **Step 2: Chụp ảnh** bằng Chrome headless (`--virtual-time-budget=8000`) hoặc chụp tay khi khung chat đang mở và có câu trả lời tiếng Anh. Kiểm tra ảnh: chữ rõ, không lộ key.
- [ ] **Step 3: Viết bản nháp Upwork**: tiêu đề (≤ 50 ký tự), vai trò, mô tả (tiếng Anh đơn giản), skills, danh sách ảnh nên dùng, kèm 1 dòng bổ sung cho mục "What I can do" trong profile.
- [ ] **Step 4: Chạy** `php artisan test --filter=Chat` lần cuối. Kỳ vọng: PASS.
- [ ] **Step 5: Commit** `docs: document AI travel assistant with screenshots`. **Hỏi người dùng trước khi `git push`.**
