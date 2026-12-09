{{-- [VIEW] Nút "Compare" đặt cạnh nút "Book" của khách sạn (trang thành phố, trang khách sạn).
Bấm để thêm / bỏ khách sạn khỏi danh sách so sánh (lưu ở trình duyệt, xử lý trong public/js/compare.js).
@var object $hotel --}}
<div class="button compare_button trans_200">
    <button type="button" class="compare_toggle" data-id="{{ (int) $hotel->id }}" data-name="{{ $hotel->name }}" aria-pressed="false">
        <i class="fa fa-balance-scale"></i> <strong class="compare_toggle_text">compare</strong>{{-- không dùng <span>: .button span của template vẽ thành chấm tròn --}}
    </button>
</div>
