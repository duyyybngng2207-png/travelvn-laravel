<?php

namespace App\Http\Controllers\Admin;

use App\Models\Review;
use Illuminate\Http\Request;

/**
 * /admin/reviews: duyệt / bỏ duyệt / xoá đánh giá của khách. Chỉ đánh giá đã duyệt mới hiện ra site.
 */
class ReviewController extends AdminController
{
    public function index()
    {
        // LEFT JOIN: khách sạn đã bị xoá thì đánh giá vẫn hiện để admin xử lý
        $reviews = Review::query()
            ->select('reviews.*', 'hotels.name AS hotel_name')
            ->leftJoin('hotels', 'hotels.id', '=', 'reviews.hotel_id')
            ->orderByDesc('reviews.id')
            ->paginate(self::PER_PAGE);

        return view('admin.reviews.list', ['reviews_list' => $reviews] + $this->pageData($reviews));
    }

    // Form trong bảng danh sách gửi POST is_approved = 1 (duyệt) hoặc 0 (bỏ duyệt)
    public function setApproval(Request $request, int $id)
    {
        $value = (string) $request->input('is_approved');
        if (!in_array($value, ['0', '1'], true)) {
            return redirect('admin/reviews')->with('error', 'Yêu cầu không hợp lệ');
        }

        $review = Review::find($id);
        if (!$review) {
            return redirect('admin/reviews')->with('error', 'Đánh giá không tồn tại');
        }

        $review->update(['is_approved' => (int) $value]);

        return redirect('admin/reviews')->with('success', $value === '1' ? 'Đã duyệt đánh giá' : 'Đã bỏ duyệt đánh giá');
    }

    public function destroy(int $id)
    {
        $review = Review::find($id);
        if (!$review) {
            return redirect('admin/reviews')->with('error', 'Đánh giá không tồn tại');
        }

        $review->delete();

        return redirect('admin/reviews')->with('success', 'Đã xóa đánh giá thành công');
    }
}
