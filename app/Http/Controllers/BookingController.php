<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Place;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// ======================================================================
// ĐẶT LỊCH: /book/<slug>
//   1. GET: hiện form (3 khách sạn đầu + nút "More")
//   2. AJAX GET ?more=1: trả thêm các khách sạn còn lại (moreHotels)
//   3. POST: kiểm tra form -> tính tiền -> lưu đơn Pending -> báo thành công
//   4. Admin xác nhận đơn trong /admin/bookings (Pending -> Confirmed)
// ======================================================================
class BookingController extends Controller
{
    // Số khách sạn hiện lúc đầu (phần còn lại tải AJAX qua nút "More") và tối đa
    public const INITIAL_HOTELS = 3;
    public const MAX_HOTELS = 50;

    public function show(Request $request, string $slug)
    {
        $place = Place::findByKey($slug);
        abort_unless($place, 404);

        if ($redirect = HomeController::canonical($request, $slug, $place->slug, 'book')) {
            return $redirect;
        }

        if ($request->ajax() && $request->query('more')) {
            return $this->moreHotels($request, $place->id);
        }

        $selected = (int) $request->query('hotel');
        $hotels = Hotel::byPlace($place->id, self::INITIAL_HOTELS);

        // Khách sạn đang được chọn (form vừa lỗi, hoặc ?hotel=) mà không nằm trong 3 khách sạn đầu
        // -> vẫn hiện để không mất lựa chọn của khách
        $chosen = (int) (old('hotel_id') ?: $selected);
        if ($chosen > 0 && !$hotels->contains('id', $chosen)) {
            $extra = Hotel::where('id', $chosen)->where('place_id', $place->id)->first();
            if ($extra) {
                $hotels->push($extra);
            }
        }

        return view('site.booking', [
            'place' => $place,
            'selected_hotel' => $selected,
            'hotels' => $hotels,
            'hotels_total' => min(Hotel::where('place_id', $place->id)->count(), self::MAX_HOTELS),
            'page_css' => HomeController::LISTING_CSS,
            'page_js' => [...HomeController::LISTING_JS, 'js/booking_hotels.js'],
        ]);
    }

    public function store(Request $request, string $slug)
    {
        $place = Place::findByKey($slug);
        abort_unless($place, 404);

        $hotelId = (int) $request->input('hotel_id');

        $request->validate([
            'guest_name' => 'required|string|max:100',
            'guest_email' => 'required|email|max:100',
            // Số điện thoại Việt Nam: bắt đầu bằng 0 hoặc +84, theo sau 9 chữ số
            'guest_phone' => ['required', 'regex:/^(0|\+84)[0-9]{9}$/'],
            // Ngày đi phải từ hôm nay trở đi
            'booking_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            // Khách sạn để trống hoặc 0 (radio "Tour only") = chỉ đặt tour; có chọn thì phải thuộc thành phố này
            'hotel_id' => $hotelId > 0
                ? ['integer', Rule::exists('hotels', 'id')->where('place_id', $place->id)]
                : ['nullable'],
            // Có chọn khách sạn -> bắt buộc nhập số đêm (1..30)
            'nights' => $hotelId > 0 ? 'required|integer|min:1|max:' . Booking::MAX_NIGHTS : 'nullable',
        ], [
            'guest_phone.regex' => 'The phone must start with 0 or +84, followed by 9 digits.',
            'booking_date.after_or_equal' => 'The booking date must be a valid date from today onwards.',
            'booking_date.date_format' => 'The booking date must be a valid date from today onwards.',
            'hotel_id.exists' => 'The selected hotel does not belong to this location.',
        ], [
            'guest_name' => 'name', 'guest_email' => 'email', 'guest_phone' => 'phone',
            'booking_date' => 'booking date', 'hotel_id' => 'hotel', 'nights' => 'hotel nights',
        ]);

        // Chốt giá tại thời điểm đặt. Giá lấy từ DB, KHÔNG lấy từ form -> khách không sửa được giá
        $hotel = $hotelId > 0 ? Hotel::find($hotelId) : null;
        $price = Booking::calculatePrice($hotel?->price, $hotel ? (int) $request->input('nights') : 1);

        Booking::create(array_merge([
            'place_id' => $place->id,
            'hotel_id' => $hotel?->id,                     // NULL = chỉ đặt tour
            'guest_name' => $request->input('guest_name'),
            'guest_email' => $request->input('guest_email'),
            'guest_phone' => $request->input('guest_phone'),
            'booking_date' => $request->input('booking_date'),
            'is_status' => Booking::STATUS_PENDING,        // chờ admin xác nhận
        ], $price));

        // Redirect sau POST -> F5 không gửi trùng đơn
        return redirect(book_url($place))->with('success',
            'Thank you! Your booking request has been sent and we will contact you soon. Estimated total: $'
            . number_format($price['total_price']) . '.');
    }

    /**
     * AJAX GET book/<slug>?more=1&exclude=1,2,3 -> JSON { html, count }:
     * các khách sạn còn lại (bỏ id đã hiện), render bằng cùng partial với lúc tải trang.
     */
    private function moreHotels(Request $request, int $placeId)
    {
        if ($deny = $this->throttle('book_more_hotels', 20, 10)) {
            return $deny;
        }

        $exclude = array_slice(array_filter(array_map('intval', explode(',', (string) $request->query('exclude')))), 0, self::MAX_HOTELS);
        $hotels = Hotel::byPlace($placeId, max(0, self::MAX_HOTELS - count($exclude)), $exclude);

        return response()->json([
            'count' => $hotels->count(),
            'html' => view('site.partials.booking_hotel_options', [
                'hotels' => $hotels,
                'current_hotel' => '', // khách sạn đang chọn luôn nằm trong phần đã hiện
            ])->render(),
        ])->withHeaders(['Vary' => 'X-Requested-With', 'Cache-Control' => 'no-store']);
    }
}
