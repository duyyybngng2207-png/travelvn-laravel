<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// ======================================================================
// BẢNG ĐỊNH TUYẾN. URL giữ nguyên như bản CodeIgniter (application/config/routes.php),
// chỉ khác: phân trang admin dùng ?page=2 thay cho /admin/places/10.
// ======================================================================

// Phần đuôi URL dạng slug: chữ, số, dấu "-"
$slug = '[a-zA-Z0-9-]+';

// ---------------- TRANG KHÁCH ----------------
Route::get('/', [HomeController::class, 'index']);
Route::get('continent/{slug}', [HomeController::class, 'continent'])->where('slug', $slug);
Route::get('country/{slug}', [HomeController::class, 'country'])->where('slug', $slug);
Route::get('place/{slug}', [HomeController::class, 'place'])->where('slug', $slug);

// Khách sạn: hotel/12-ten-khach-san (hoặc hotel/12, controller tự 301 sang URL đầy đủ)
Route::get('hotel/{id}-{slug}', [HomeController::class, 'hotel'])->where(['id' => '[0-9]+', 'slug' => $slug]);
Route::get('hotel/{id}', [HomeController::class, 'hotel'])->where('id', '[0-9]+');

// Trang vùng cũ đã thay bằng trang quốc gia -> 301 về trang chủ để link cũ không bị 404
Route::permanentRedirect('category/{slug}', '/')->where('slug', $slug);

// Đặt lịch theo thành phố: GET hiện form (+ AJAX nút "More hotels"), POST gửi đơn
Route::get('book/{slug}', [BookingController::class, 'show'])->where('slug', $slug);
Route::post('book/{slug}', [BookingController::class, 'store'])->where('slug', $slug);

// Viết đánh giá khách sạn: review/12-ten-khach-san
Route::get('review/{id}-{slug}', [ReviewController::class, 'show'])->where(['id' => '[0-9]+', 'slug' => $slug]);
Route::get('review/{id}', [ReviewController::class, 'show'])->where('id', '[0-9]+');
Route::post('review/{id}-{slug}', [ReviewController::class, 'store'])->where(['id' => '[0-9]+', 'slug' => $slug]);
Route::post('review/{id}', [ReviewController::class, 'store'])->where('id', '[0-9]+');

// Tin tức: /news, /news/page/2, /news/<slug>
Route::get('news', [BlogController::class, 'index']);
Route::get('news/page/{page}', [BlogController::class, 'index'])->where('page', '[0-9]+');
Route::get('news/{slug}', [BlogController::class, 'detail'])->where('slug', $slug);

// So sánh khách sạn: /compare?hotels=5,7,9 (tối đa 4; danh sách chọn lưu ở trình duyệt - public/js/compare.js)
Route::get('compare', [CompareController::class, 'index']);

Route::get('about', [AboutController::class, 'index']);
Route::get('contact', [ContactController::class, 'index']);
Route::post('contact/send', [ContactController::class, 'send']);     // form liên hệ (POST thường hoặc AJAX)

Route::get('search', [SearchController::class, 'index']);            // trang kết quả tìm kiếm
Route::get('search/suggest', [SearchController::class, 'suggest']);  // gợi ý khi đang gõ (AJAX, trả JSON)

// Chatbot gợi ý khách sạn (AJAX, trả JSON). throttle:10,1 = tối đa 10 tin nhắn / phút mỗi IP,
// tránh tốn hết lượt miễn phí của API AI
Route::post('chat', [ChatController::class, 'send'])->middleware('throttle:10,1');
Route::post('chat/reset', [ChatController::class, 'reset']);         // nút "New chat": xoá lịch sử hội thoại

// ---------------- ĐĂNG NHẬP ----------------
Route::get('login', [AuthController::class, 'showLogin']);
Route::post('login', [AuthController::class, 'login']);
Route::get('logout', [AuthController::class, 'logout']);

// ---------------- TRANG QUẢN TRỊ ----------------
// middleware('admin'): bắt buộc đăng nhập với role = admin (app/Http/Middleware/EnsureAdmin.php)
Route::prefix('admin')->middleware('admin')->group(function () {
    Route::redirect('/', '/admin/places');

    // Mẫu chung cho mỗi bảng: danh sách, form thêm (GET hiện form / POST lưu),
    // form sửa (GET / POST), xoá (chỉ POST: nút xoá nằm trong form có CSRF token)
    $crud = [
        // URL => [Controller, tên dùng trong URL sửa/xoá: editPlace, deletePlace...]
        'places' => [Admin\PlaceController::class, 'Place'],
        'continents' => [Admin\ContinentController::class, 'Continent'],
        'countries' => [Admin\CountryController::class, 'Country'],
        'categories' => [Admin\CategoryController::class, 'Category'],
        'hotels' => [Admin\HotelController::class, 'Hotel'],
        'posts' => [Admin\PostController::class, 'Post'],
    ];
    foreach ($crud as $table => [$controller, $name]) {
        Route::get($table, [$controller, 'index']);
        Route::get("$table/add", [$controller, 'create']);
        Route::post("$table/add", [$controller, 'store']);
        Route::get("$table/edit{$name}/{id}", [$controller, 'edit'])->whereNumber('id');
        Route::post("$table/edit{$name}/{id}", [$controller, 'update'])->whereNumber('id');
        Route::post("$table/delete{$name}/{id}", [$controller, 'destroy'])->whereNumber('id');
    }

    // Đơn đặt lịch: không có form thêm / sửa, chỉ đổi trạng thái
    Route::get('bookings', [Admin\BookingController::class, 'index']);
    Route::get('bookings/detail/{id}', [Admin\BookingController::class, 'detail'])->whereNumber('id');
    Route::post('bookings/updateStatus/{id}', [Admin\BookingController::class, 'updateStatus'])->whereNumber('id');
    Route::post('bookings/deleteBooking/{id}', [Admin\BookingController::class, 'destroy'])->whereNumber('id');

    // Đánh giá: duyệt / bỏ duyệt (chỉ đánh giá đã duyệt mới hiện ra site), xoá
    Route::get('reviews', [Admin\ReviewController::class, 'index']);
    Route::post('reviews/setApproval/{id}', [Admin\ReviewController::class, 'setApproval'])->whereNumber('id');
    Route::post('reviews/deleteReview/{id}', [Admin\ReviewController::class, 'destroy'])->whereNumber('id');
});
