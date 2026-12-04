<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Đơn đặt lịch. LUỒNG TRẠNG THÁI:
 *   1 Pending   : khách vừa gửi form trên trang book/<slug>
 *   2 Confirmed : admin xác nhận trong trang quản trị
 *   3 Completed : tự chuyển khi đã qua ngày đi -> lúc này khách mới được viết đánh giá
 */
class Booking extends Model
{
    public const STATUS_PENDING = 1;
    public const STATUS_CONFIRMED = 2;
    public const STATUS_COMPLETED = 3;

    // Số đêm khách sạn tối đa cho 1 đơn
    public const MAX_NIGHTS = 30;

    protected $guarded = ['id'];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    /**
     * Đơn kèm tên địa điểm + khách sạn. INNER JOIN places: đơn mất địa điểm không hiện.
     * LEFT JOIN hotels: đơn "chỉ tour" không có khách sạn vẫn được lấy.
     */
    public static function withNames(): Builder
    {
        return static::query()
            ->select('bookings.*', 'places.name AS place_name', 'places.address AS place_address',
                'hotels.name AS hotel_name', 'hotels.address AS hotel_address',
                'hotels.price AS current_hotel_price', 'hotels.rating AS hotel_rating')
            ->join('places', 'places.id', '=', 'bookings.place_id')
            ->leftJoin('hotels', 'hotels.id', '=', 'bookings.hotel_id');
    }

    /**
     * Tổng tiền = giá khách sạn/đêm × số đêm (không đặt khách sạn thì 0).
     * Trả mảng có key trùng tên cột -> gộp thẳng vào dữ liệu lưu đơn.
     */
    public static function calculatePrice(?int $hotelPrice = null, int $nights = 1): array
    {
        // Ép số đêm vào khoảng 1..30 (khách sửa HTML gửi số âm / quá lớn cũng không sao)
        $nights = max(1, min(self::MAX_NIGHTS, $nights));

        return [
            'nights' => $nights,
            'place_price' => null,
            'hotel_price' => $hotelPrice,      // giá/đêm chốt tại thời điểm đặt
            'total_price' => $hotelPrice === null ? 0 : $hotelPrice * $nights,
        ];
    }

    /**
     * Đơn "Đã xác nhận" mà ngày đi <= hôm nay -> "Đã hoàn thành". Trả về số đơn vừa cập nhật.
     * Gọi trước khi kiểm tra quyền viết review, ở trang admin và trong lệnh `php artisan bookings:complete`.
     */
    public static function autoCompletePast(): int
    {
        return static::query()
            ->where('is_status', self::STATUS_CONFIRMED)
            ->where('booking_date', '<', now()->addDay()->startOfDay())
            ->update(['is_status' => self::STATUS_COMPLETED, 'updated_at' => now()]);
    }

    /** Email này có đơn "Đã hoàn thành" ở khách sạn này không -> được viết đánh giá. */
    public static function hasCompleted(string $email, int $hotelId): bool
    {
        return static::query()
            ->where('guest_email', $email)
            ->where('hotel_id', $hotelId)
            ->where('is_status', self::STATUS_COMPLETED)
            ->exists();
    }
}
