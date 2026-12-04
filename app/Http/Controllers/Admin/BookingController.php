<?php

namespace App\Http\Controllers\Admin;

use App\Models\Booking;
use Illuminate\Http\Request;

/**
 * /admin/bookings: nơi admin xác nhận đơn khách gửi từ trang /book/<slug> (Pending -> Confirmed).
 */
class BookingController extends AdminController
{
    public function index()
    {
        // Đơn "Đã xác nhận" đã đến ngày đi -> tự chuyển "Đã hoàn thành" (view báo nếu có đơn vừa chuyển)
        $autoCompleted = Booking::autoCompletePast();

        $bookings = Booking::withNames()->orderByDesc('bookings.id')->paginate(self::PER_PAGE);

        return view('admin.bookings.list', [
            'bookings_list' => $bookings,
            'auto_completed' => $autoCompleted,
        ] + $this->pageData($bookings));
    }

    public function detail(int $id)
    {
        // Cập nhật trạng thái trước để trang chi tiết hiện đúng
        Booking::autoCompletePast();

        $booking = Booking::withNames()->where('bookings.id', $id)->first();
        if (!$booking) {
            return redirect('admin/bookings')->with('error', 'Lịch đặt không tồn tại');
        }

        return view('admin.bookings.detail', ['booking' => $booking]);
    }

    // Đổi trạng thái (ô chọn trạng thái trong danh sách gửi POST is_status = 1 / 2 / 3)
    public function updateStatus(Request $request, int $id)
    {
        $status = (string) $request->input('is_status');
        if (!in_array($status, ['1', '2', '3'], true)) {
            return redirect('admin/bookings')->with('error', 'Trạng thái không hợp lệ!');
        }

        $booking = Booking::find($id);
        if (!$booking) {
            return redirect('admin/bookings')->with('error', 'Lịch đặt không tồn tại');
        }

        $booking->update(['is_status' => (int) $status]);

        return redirect('admin/bookings')->with('success', 'Đã cập nhật trạng thái thành công!');
    }

    public function destroy(int $id)
    {
        $booking = Booking::find($id);
        if (!$booking) {
            return redirect('admin/bookings')->with('error', 'Lịch đặt không tồn tại');
        }

        $booking->delete();

        return redirect('admin/bookings')->with('success', 'Đã xóa lịch đặt thành công!');
    }
}
