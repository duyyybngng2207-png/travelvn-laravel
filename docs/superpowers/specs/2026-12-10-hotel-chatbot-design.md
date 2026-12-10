# Thiết kế: Chatbot gợi ý khách sạn (TravelVN Laravel)

Ngày: 2026-12-10

## 1. Mục đích và lý do

Thêm trợ lý chat AI vào trang khách. Trợ lý giúp khách **chọn khách sạn hợp túi tiền** khi họ đã biết sẽ đi nước nào, và **gợi ý nên đi đâu** khi họ chưa chọn nơi đến.

Lý do làm: đây là dự án portfolio. Tính năng này là bằng chứng thật cho dòng "AI chatbot" trên profile Upwork và GitHub. Vì vậy chatbot phải chạy ổn định khi chụp demo, code đọc được, và README giải thích rõ cách hoạt động.

## 2. Mục tiêu / Không làm / Không được xảy ra

**Mục tiêu**
- Khách hỏi bằng câu tự nhiên, ví dụ "Going to Vietnam, ~$60/night, with kids" hoặc "Tôi có 50$/đêm, muốn đi biển". Chatbot trả về 3–5 khách sạn kèm một câu giải thích cho mỗi khách sạn.
- Khi khách chưa chọn nơi, chatbot gợi ý thành phố/quốc gia dựa trên khoảng giá khách sạn có trong database.
- Mỗi khách sạn được gợi ý hiện thành thẻ gồm ảnh, tên, thành phố, giá/đêm, số sao, lý do, nút **View** (trang chi tiết) và **Compare** (dùng cơ chế so sánh có sẵn).
- Chatbot trả lời bằng ngôn ngữ khách dùng.
- Miễn phí hoàn toàn: dùng gói API free của Gemini.

**Không làm**
- Đặt phòng hoặc thanh toán qua chat
- Đưa web lên server thật
- Nói bằng giọng, trả lời từng chữ (streaming)
- Trang admin xem lịch sử chat
- Tài khoản hoặc lưu lịch sử chat vào database

**Không được xảy ra (dù chatbot vẫn "chạy")**
- Gợi ý khách sạn không có trong database, hoặc hiện giá/số sao sai
- Lộ API key: commit `.env`, gửi key xuống trình duyệt
- Lỗi AI (hết lượt, mất mạng) làm trang web bị lỗi trắng

## 3. Ràng buộc

- Laravel 13, PHP 8.3, Blade + jQuery, MySQL `travel_hn`. Không thêm framework JS.
- **Không cài SDK.** Gọi API bằng `Illuminate\Support\Facades\Http`.
- Dữ liệu: khoảng 260 khách sạn, 25 thành phố (`places`, nối `countries`). Cột liên quan: `price` (USD/đêm), `rating` (sao), `rating_count`, `amenities` (JSON), `description`, `guest_insights` (JSON). Dữ liệu viết bằng tiếng Anh.
- Gói free của Gemini giới hạn số lượt mỗi phút/ngày, và Google có thể dùng nội dung chat ở gói free. Chấp nhận được vì dữ liệu là demo công khai.
- Comment trong code viết tiếng Việt, theo phong cách đang có.
- Đầu ra trong view phải escape. Form/AJAX POST giữ CSRF.

## 4. Các cách đã cân nhắc

| Cách | Ưu | Nhược | Kết quả |
|---|---|---|---|
| **A. Gemini API gói free** | Chất lượng tốt, tiếng Việt tốt, chỉ cần API key, không cần thẻ | Cần internet, giới hạn lượt | **Chọn** |
| B. Ollama chạy trên máy | Không giới hạn, offline | Cần máy mạnh, model nhỏ trả lời kém, nhất là tiếng Việt | Không chọn, nhưng vẫn hỗ trợ qua client tương thích OpenAI (mục 5.2) |
| C. Bot lọc từ khóa, không dùng AI | Miễn phí, đơn giản | Không còn là "AI chatbot", trái mục đích | Loại |
| ChatGPT/OpenAI API | Chất lượng tốt | Không có gói free | Loại làm mặc định, vẫn hỗ trợ qua cấu hình |

Bạn chọn A.

## 5. Cách làm

### 5.1 Luồng xử lý (gọi hàm, tức function calling)

1. Trình duyệt gửi `POST /chat` với `{message}` kèm CSRF token.
2. Server lấy lịch sử hội thoại trong session (tối đa 10 lượt gần nhất), thêm tin nhắn mới, rồi gửi cho model kèm **system prompt** và **2 công cụ**:
   - `search_hotels(country?, city?, max_price?, min_price?, min_stars?, keywords?)`: Eloquent lọc theo nước/thành phố (so tên không phân biệt hoa thường), giá, sao. `keywords` tìm trong `amenities`/`description` (ví dụ "pool", "beach", "family"). Sắp theo điểm và số lượt đánh giá. Trả tối đa 15 khách sạn dạng gọn: id, tên, thành phố, quốc gia, giá, sao, điểm, 5 tiện nghi đầu.
   - `list_destinations(max_price?)`: mỗi thành phố gồm quốc gia, số khách sạn, giá thấp nhất/trung bình, và số khách sạn ≤ `max_price` nếu có.
3. Server chạy công cụ model yêu cầu, gửi kết quả lại cho model. Tối đa **3 vòng gọi công cụ** cho một tin nhắn.
4. Model trả về **JSON có cấu trúc**: `{ "reply": "...", "hotel_ids": [..], "reasons": {"<id>": "..."} }`.
5. Server **kiểm tra lại**: chỉ giữ các `hotel_ids` có trong kết quả công cụ của lượt này, tối đa 5. Thông tin trên thẻ (tên, giá, sao, ảnh, link) **lấy từ database**, không lấy từ chữ model viết.
6. Trả JSON `{reply, hotels: [{id, name, city, price, stars, thumbnail, url, reason}]}`. Lưu lượt hội thoại (chỉ phần chữ) vào session.

### 5.2 Đổi nhà cung cấp AI

- Interface `App\Services\Chat\LlmClient` có hàm gửi tin nhắn kèm công cụ và nhận về lời gọi công cụ hoặc chữ trả lời.
- `GeminiClient`: mặc định, dùng REST API `generateContent` của Gemini.
- `OpenAiCompatibleClient`: dùng chuẩn `/v1/chat/completions`, nên chạy được với OpenAI và cả **Ollama** (Ollama có endpoint tương thích OpenAI). Nhờ vậy câu "works with Gemini, OpenAI or a local model" trong README là thật.
- Chọn nhà cung cấp trong `config/chatbot.php` qua `.env`:
  `CHATBOT_PROVIDER=gemini`, `GEMINI_API_KEY=`, `GEMINI_MODEL=`, `OPENAI_BASE_URL=`, `OPENAI_API_KEY=`, `OPENAI_MODEL=`.
  Thêm các biến này vào `.env.example`, để trống key.

### 5.3 System prompt (nội dung chính)

- Vai trò: trợ lý đặt phòng của TravelVN, chỉ bàn về chọn khách sạn và nơi đến có trên trang.
- Luôn dùng công cụ để lấy dữ liệu. Không bịa khách sạn, giá hay tiện nghi.
- Khách thiếu ngân sách hoặc nơi đến: hỏi lại **một** câu ngắn, hoặc gợi ý theo khoảng giá phổ biến.
- Không có khách sạn khớp: nói thật, rồi đề xuất nới điều kiện (giá cao hơn, thành phố gần).
- Trả lời ngắn, cùng ngôn ngữ với khách. Câu hỏi ngoài chủ đề: lịch sự kéo về chủ đề chọn khách sạn.
- Giá tính bằng USD/đêm theo dữ liệu trang.

### 5.4 Giao diện

- Partial `resources/views/site/partials/chatbot.blade.php`, include trong `site/layout.blade.php`, nên trang khách nào cũng có.
- Nút tròn ở góc dưới bên phải. Bấm vào mở khung chat khoảng 360×520px (toàn màn hình trên điện thoại).
- Lời chào kèm **3 câu gợi ý bấm nhanh**, ví dụ: "Hotels in Vietnam under $60", "Where can I go with $50/night?", "Family hotel with a pool".
- Hiện chấm "đang gõ..." khi chờ. Thẻ khách sạn như mô tả ở mục 2. Nút Compare gọi cùng logic với `public/js/compare.js`.
- JS riêng: `public/js/chatbot.js` (jQuery). CSS riêng: `public/css/chatbot.css`. Chữ model trả về được chèn dạng **text** (không chèn HTML), xuống dòng giữ nguyên.

### 5.5 Lỗi và giới hạn

- Route có `throttle` (ví dụ 10 lượt/phút mỗi IP) và giới hạn độ dài tin nhắn (500 ký tự).
- API báo hết lượt (429), quá thời gian (timeout 20 giây) hoặc lỗi mạng: trả câu thân thiện "Assistant is busy, please try again in a minute". Ghi log, không trả lỗi 500.
- Chưa có API key: nút chat vẫn hiện, mở ra báo "Chatbot is not configured", không gọi API.

### 5.6 Kiểm thử

- PHPUnit Feature test dùng `Http::fake()`, không gọi API thật:
  - Model gọi `search_hotels`, server trả thẻ khách sạn đúng dữ liệu database
  - Model trả `hotel_id` không có trong kết quả công cụ thì bị loại
  - Lỗi 429 thì trả câu thân thiện, mã 200
  - Thiếu key thì báo chưa cấu hình
  - Thiếu CSRF hoặc tin nhắn quá dài thì bị từ chối
- Unit test cho `search_hotels`/`list_destinations` với dữ liệu mẫu (factory hoặc seed nhỏ).
- Kiểm tra tay trên `http://travelvn-laravel.test` (hoặc URL Laragon đang dùng) với key Gemini thật.

### 5.7 Sản phẩm bàn giao cho portfolio

- README: mục mới "AI Travel Assistant" gồm mô tả, sơ đồ luồng ngắn (khách hỏi → AI gọi công cụ → truy vấn MySQL → thẻ khách sạn), cách cấu hình `.env`, ảnh chụp và một GIF ngắn.
- Ảnh và GIF trong `docs/screenshots/` (chat tiếng Anh).
- Bản nháp nội dung Portfolio trên Upwork (tiêu đề, mô tả, vai trò) và câu bổ sung cho phần giới thiệu profile.
- Commit và push lên GitHub **chỉ sau khi người dùng đồng ý**. Không thêm dòng Claude co-author.

## 6. Phần để người làm quyết định

- Tên model Gemini cụ thể: chọn model Flash mới nhất còn trong gói free lúc làm (kiểm tra trong AI Studio), đặt làm mặc định trong config.
- Cách khai báo công cụ và JSON schema chính xác cho từng nhà cung cấp.
- Chi tiết CSS, miễn hợp với giao diện hiện tại của trang.
- Cách cài thanh "đang gõ" và cuộn khung chat.

## 7. Việc cần người dùng làm

- Tạo API key Gemini miễn phí trong Google AI Studio và dán vào `.env` (không gửi key qua chat).
- Bật MySQL trong Laragon khi chạy thử.
