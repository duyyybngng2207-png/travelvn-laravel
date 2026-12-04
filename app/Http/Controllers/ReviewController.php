<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Review;
use Illuminate\Http\Request;

// ======================================================================
// FORM VIẾT ĐÁNH GIÁ: /review/<id>-<slug>
// LUỒNG: khách nhập email -> email phải có đơn "Completed" ở khách sạn này và chưa đánh giá
//        -> lưu với is_approved = 0 -> chờ admin duyệt
// ======================================================================
class ReviewController extends Controller
{
    private const THANK_YOU = 'Thank you! Your review will be published after it has been approved.';

    public function show(int $id, string $slug = '')
    {
        $hotel = Hotel::detail($id);
        abort_unless($hotel, 404);

        // Thiếu hoặc sai phần tên thì 301 về URL chuẩn (giống trang khách sạn)
        if (url('review/' . $id . ($slug !== '' ? '-' . $slug : '')) !== review_url($hotel)) {
            return redirect(review_url($hotel), 301);
        }

        return view('site.reviews', [
            'hotel' => $hotel,
            'page_css' => HomeController::LISTING_CSS,
            'page_js' => HomeController::LISTING_JS,
        ]);
    }

    public function store(Request $request, int $id)
    {
        $hotel = Hotel::detail($id);
        abort_unless($hotel, 404);

        // Bẫy chống bot: người thật không thấy ô "website" nên để trống.
        // Bot tự điền mọi ô -> giả vờ thành công nhưng không lưu gì
        if (trim((string) $request->input('website')) !== '') {
            return redirect(review_url($hotel))->with('success', self::THANK_YOU);
        }

        // Đơn đã đến ngày đi -> "Đã hoàn thành" trước khi kiểm tra quyền viết review
        Booking::autoCompletePast();

        $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', function ($attribute, $value, $fail) use ($hotel) {
                $email = strtolower(trim($value));
                if (!Booking::hasCompleted($email, $hotel->id)) {
                    $fail('We could not find a completed stay at this hotel for this email address.');
                } elseif (Review::where('email', $email)->where('hotel_id', $hotel->id)->exists()) {
                    $fail('This email address has already reviewed this hotel.');
                }
            }],
            'rating' => 'required|in:1,2,3,4,5',
            'content' => 'required|string|min:10|max:1000',
        ], [], ['name' => 'full name', 'content' => 'review']);

        Review::create([
            'hotel_id' => $hotel->id,
            'name' => $request->input('name'),
            'email' => strtolower(trim($request->input('email'))),   // viết thường để so trùng
            'content' => $request->input('content'),
            'rating' => (int) $request->input('rating'),
            'is_approved' => 0,                                       // chờ duyệt
        ]);

        return redirect(review_url($hotel))->with('success', self::THANK_YOU);
    }
}
