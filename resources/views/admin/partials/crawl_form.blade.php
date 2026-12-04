{{-- [VIEW] Khung "Crawl dữ liệu từ KAYAK" ở đầu các trang danh sách admin (khách sạn, địa điểm, quốc gia, bài viết...).
Crawler (crawler/Brand.php) CHƯA chuyển sang bản Laravel -> chỉ hiện ghi chú + link sang bản CodeIgniter,
không để form gửi tới URL không tồn tại. Biến nhận vào: $label, $hint (các biến khác của bản CI được bỏ qua). --}}
<div class="card card-outline card-info mb-3">
    <div class="card-header">
        <h3 class="card-title"><i class="bi bi-cloud-download"></i> {{ $label }}</h3>
    </div>
    <div class="card-body">
        <p class="mb-1">Crawler chưa có trong bản Laravel. Hãy crawl trên trang quản trị bản CodeIgniter:
            <a href="http://travelvn.test/{{ request()->path() }}" target="_blank" rel="noopener">travelvn.test/{{ request()->path() }}</a>
            (hai bản dùng chung database nên dữ liệu crawl về sẽ hiện ở đây).</p>
        @if (!empty($hint))
            <small class="text-muted">{{ $hint }}</small>
        @endif
    </div>
</div>
