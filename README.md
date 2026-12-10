# 🌏 TravelVN (Laravel): Website du lịch & Trang quản trị

Website đặt tour du lịch gồm **trang khách hàng** và **trang quản trị (Admin Panel)**.

Đây là bản **viết lại bằng Laravel 13** của dự án [TravelVN (CodeIgniter 3)](https://github.com/duyyybngng2207-png/travelvn). Giao diện và chức năng giữ nguyên, phần code được chuyển sang cách làm chuẩn của Laravel.

**Công nghệ:** PHP 8.3 · Laravel 13 · Eloquent ORM · Blade · MySQL · Bootstrap · jQuery · Gemini API (function calling)

| | |
|---|---|
| 🌐 **Trang khách hàng** | [Xem chức năng ↓](#-trang-khách-hàng) |
| 🤖 **Trợ lý AI gợi ý khách sạn** | [Xem chi tiết ↓](#-trợ-lý-ai-gợi-ý-khách-sạn) |
| 🔐 **Trang quản trị (Admin)** | [Xem chức năng ↓](#-trang-quản-trị-admin-panel) |
| 🔄 **Chuyển từ CodeIgniter sang Laravel** | [Xem chi tiết ↓](#-chuyển-từ-codeigniter-3-sang-laravel) |
| 🔑 **Tài khoản admin demo** | `admin` / `123456` |

---

## 🌐 Trang khách hàng

![Trang chủ](docs/screenshots/home.png)

- **Trang chủ:** slider, địa điểm nổi bật, khách sạn đang hot, bài viết mới
- **Duyệt theo cấp:** Châu lục → Quốc gia → Thành phố → Khách sạn
- **Lọc thành phố** theo tên và số sao, chạy AJAX, không tải lại trang
- **Tìm kiếm** địa điểm, quốc gia, khách sạn, bài viết, có gợi ý khi đang gõ
- **Đặt tour / khách sạn:** chọn số đêm, **tự tính tổng tiền** (giá lấy từ database, khách không sửa được)
- **Đánh giá:** chỉ khách **đã có đơn hoàn thành** mới viết được, và đánh giá chỉ hiện sau khi admin duyệt
- **So sánh khách sạn:** chọn tối đa 4 khách sạn bằng nút **Compare** để xem cạnh nhau giá, số sao, điểm khách theo từng hạng mục, tiện nghi chính, cùng **ưu / nhược điểm** sinh tự động từ dữ liệu. Ô tốt nhất của mỗi dòng được tô nổi, và danh sách chọn nằm trên URL nên gửi link cho người khác được
- **Tin tức / Blog, Liên hệ, Giới thiệu**

| Chi tiết khách sạn | Đặt chỗ |
|---|---|
| ![Khách sạn](docs/screenshots/hotel.png) | ![Đặt chỗ](docs/screenshots/booking.png) |

**So sánh khách sạn** (`/compare`)

![So sánh khách sạn](docs/screenshots/compare.png)

---

## 🤖 Trợ lý AI gợi ý khách sạn

Khung chat ở góc phải mọi trang khách. Khách hỏi bằng câu bình thường (tiếng Anh, tiếng Việt...), trợ lý gợi ý **khách sạn có thật trên web** hợp với nơi đến và túi tiền, hoặc gợi ý **nên đi đâu** khi khách chưa chọn nơi.

| Hỏi theo nơi đến và ngân sách | Gợi ý nơi đến theo ngân sách |
|---|---|
| ![Chatbot - khách sạn](docs/screenshots/chatbot.png) | ![Chatbot - nơi đến](docs/screenshots/chatbot-destinations.png) |

**Cách hoạt động (function calling):**

```
Khách hỏi  →  AI chọn công cụ  →  server truy vấn MySQL  →  AI chọn 3-5 khách sạn + lý do  →  thẻ khách sạn (dữ liệu từ DB)
```

- AI không tự biết dữ liệu. Nó gọi 2 công cụ do server cung cấp: `search_hotels` (lọc theo quốc gia, thành phố, giá, số sao, tiện nghi) và `list_destinations` (các thành phố kèm khoảng giá).
- **Chống bịa dữ liệu:** server chỉ giữ những khách sạn mà công cụ thực sự trả về. Tên, giá, số sao, ảnh trên thẻ đều lấy từ database, không lấy từ chữ AI viết.
- Mỗi thẻ có nút **View** (trang chi tiết) và **Compare** (thêm vào trang so sánh).
- Lịch sử hội thoại lưu trong session. Giới hạn 10 tin nhắn / phút mỗi IP. AI lỗi hay hết lượt thì báo "thử lại sau", trang không bị lỗi.
- **Đổi nhà cung cấp AI chỉ cần sửa `.env`:** Gemini (có gói miễn phí), OpenAI, hoặc model chạy trên máy bằng Ollama.
- Có 42 test tự động cho chatbot (PHPUnit), giả lập API nên chạy test không tốn lượt: `php artisan test --filter=Chat`. Toàn bộ dự án: `php artisan test` (45 test)

**Cấu hình** (trong `.env`):

| Biến | Ý nghĩa |
|---|---|
| `CHATBOT_PROVIDER` | `gemini` (mặc định) hoặc `openai` |
| `GEMINI_API_KEY` | Key miễn phí lấy ở [Google AI Studio](https://aistudio.google.com) → **Get API key** |
| `GEMINI_MODEL` | Mặc định `gemini-3.5-flash-lite` (nhanh, hạn mức gói free cao hơn bản flash) |
| `OPENAI_BASE_URL`, `OPENAI_API_KEY`, `OPENAI_MODEL` | Dùng OpenAI, hoặc Ollama: `OPENAI_BASE_URL=http://localhost:11434/v1`, để trống key |

Chưa có key thì khung chat vẫn hiện và báo "chưa cấu hình", các trang khác chạy bình thường.

---

## 🔐 Trang quản trị (Admin Panel)

Đăng nhập tại **`/login`**, tài khoản demo **`admin` / `123456`**.

![Admin - Danh sách địa điểm](docs/screenshots/admin.png)

- **Quản lý (thêm / sửa / xoá, phân trang, tải ảnh):** Địa điểm · Châu lục · Quốc gia · Danh mục · Khách sạn · Bài viết
- **Quản lý đơn đặt chỗ:** xem chi tiết, đổi trạng thái *Chờ xác nhận → Đã xác nhận → Hoàn thành*
- **Duyệt đánh giá** trước khi hiện lên trang khách
- **Tự động hoàn thành đơn:** lệnh `php artisan bookings:complete` chạy mỗi ngày lúc 00:05 (Laravel Scheduler)

![Admin - Chi tiết đơn](docs/screenshots/admin-bookings.png)

---

## 🔄 Chuyển từ CodeIgniter 3 sang Laravel

| Bản CodeIgniter 3 | Bản Laravel |
|---|---|
| Model + Query Builder | **Eloquent Model** (`app/Models/`) |
| View PHP thuần | **Blade** có layout chung (`@extends`, `@include`) |
| `Admin_Controller` kiểm tra đăng nhập | **Middleware** `EnsureAdmin` |
| `form_validation` | **Validation** của Laravel, thông báo lỗi tiếng Việt |
| Thư viện phân trang | **Paginator** giao diện Bootstrap 5 |
| Cron gọi controller | **Artisan command** + **Scheduler** |
| Thư viện chống spam tự viết | **RateLimiter** của Laravel |

**Bảo mật:**
- Mọi form có CSRF token.
- Mật khẩu mã hoá bằng `password_hash`.
- Dữ liệu in ra trang đều được escape để chống XSS.
- Truy vấn database dùng Eloquent / binding, không nối chuỗi SQL.

**Lỗi của bản cũ đã sửa trong bản này:**
- Form liên hệ ở trang chủ gửi sai địa chỉ.
- Link xoá đơn trong admin bị thiếu dấu `/`.
- Link "About" và "Contact" ở footer bị hỏng.

> **Chưa chuyển:** crawler thu thập dữ liệu vẫn nằm ở bản CodeIgniter. Hai bản dùng chung database, nên dữ liệu crawl về vẫn hiện ở bản Laravel.

---

## 🗂️ Cấu trúc chính

```
app/
├── Http/Controllers/        # Home, Booking, Review, Blog, Search, Contact, Compare, Auth...
│   └── Admin/               # Controller trang quản trị
├── Http/Middleware/         # EnsureAdmin: chỉ admin mới vào được /admin
├── Models/                  # Eloquent model cho từng bảng
├── Services/                # HotelComparison: gom dữ liệu và sinh ưu / nhược điểm cho trang so sánh
│   └── Chat/                # Trợ lý AI: client Gemini / OpenAI, công cụ truy vấn khách sạn, ChatAssistant
└── helpers.php              # Hàm tạo URL, slug, ảnh dùng chung
resources/views/
├── site/                    # Giao diện khách hàng
└── admin/                   # Giao diện quản trị
resources/prompts/           # System prompt của trợ lý AI
routes/web.php               # Toàn bộ đường dẫn, giữ nguyên URL của bản cũ
database/travel_hn.sql       # Database đầy đủ + dữ liệu mẫu
```

## ⚙️ Cài đặt và chạy

**Yêu cầu:** PHP 8.3+, MySQL 8, Composer (ví dụ dùng Laragon)

```bash
# 1. Tải code và cài thư viện
git clone https://github.com/duyyybngng2207-png/travelvn-laravel.git
cd travelvn-laravel
composer install

# 2. Tạo file cấu hình
cp .env.example .env
php artisan key:generate
```

3. File `.env` đã đặt sẵn database `travel_hn`, user `root`, mật khẩu rỗng. Máy dùng thông tin khác thì sửa các dòng `DB_` trong `.env`.
4. Tạo database tên `travel_hn`, rồi import file `database/travel_hn.sql`
5. (Tuỳ chọn) Bật trợ lý AI: dán key Gemini miễn phí vào dòng `GEMINI_API_KEY=` trong `.env`
6. Chạy `php artisan serve` rồi mở trình duyệt:
   - Trang khách hàng: `http://127.0.0.1:8000`
   - Trang admin: `http://127.0.0.1:8000/login` → `admin` / `123456`

---

👤 **Tác giả:** Nguyễn Duy Bằng · GitHub [@duyyybngng2207-png](https://github.com/duyyybngng2207-png)
