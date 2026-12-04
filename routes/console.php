<?php

use App\Models\Booking;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Đơn "Đã xác nhận" đã đến ngày đi -> "Đã hoàn thành" (thay cho controllers/Cron.php của bản CI).
// Chạy tay: php artisan bookings:complete
Artisan::command('bookings:complete', function () {
    $count = Booking::autoCompletePast();
    $this->info(now()->format('Y-m-d H:i:s') . " - Đã chuyển {$count} booking sang 'Đã hoàn thành'.");
})->purpose('Chuyển các đơn đã qua ngày đi sang trạng thái Hoàn thành');

// Tự chạy lúc 00:05 mỗi ngày. Trên server chỉ cần 1 dòng crontab:
//   * * * * * cd /duong-dan/travelvn-laravel && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('bookings:complete')->dailyAt('00:05');
