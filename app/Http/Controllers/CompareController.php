<?php

namespace App\Http\Controllers;

use App\Services\HotelComparison;
use Illuminate\Http\Request;

// ======================================================================
// SO SÁNH KHÁCH SẠN: /compare?hotels=5,7,9 (tối đa 4 khách sạn)
// Danh sách khách sạn khách đã chọn lưu ở trình duyệt (localStorage, xem public/js/compare.js),
// trang này chỉ đọc id trên URL -> link so sánh gửi cho người khác vẫn mở được.
// ======================================================================
class CompareController extends Controller
{
    public function index(Request $request, HotelComparison $comparison)
    {
        $rows = $comparison->build(HotelComparison::parseIds($request->query('hotels')));

        return view('site.compare', [
            'rows' => $rows,
            'category_labels' => HotelComparison::categoryLabels($rows),
            'amenity_names' => array_keys(HotelComparison::KEY_AMENITIES),
            'page_css' => HomeController::LISTING_CSS,
            'page_js' => HomeController::LISTING_JS,
        ]);
    }
}
