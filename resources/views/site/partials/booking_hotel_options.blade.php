{{-- [VIEW] Nạp ở 2 nơi: site/booking.blade.php (3 khách sạn đầu lúc tải trang) và BookingController::moreHotels()
(AJAX nút "More": render thành chuỗi HTML rồi gửi trong JSON cho js/booking_hotels.js chèn vào trang). --}}

@foreach ($hotels as $h)
    @php
$h_rating = max(0, min(5, (int) $h->rating));
@endphp
    <div class="form-check border rounded p-3 mb-2 booking_hotel_option">
        <input class="form-check-input ml-0" type="radio" name="hotel_id" id="hotel_{{ (int) $h->id }}"
               value="{{ (int) $h->id }}" data-price="{{ (int) $h->price }}"
               {{ $current_hotel === (string) (int) $h->id ? 'checked' : '' }}>
        <label class="form-check-label pl-4 w-100" for="hotel_{{ (int) $h->id }}">
            <strong>Tour + {{ $h->name }}</strong>
            @if ($h_rating > 0)
                <span class="text-warning">{{ str_repeat('★', $h_rating) }}</span>
            @endif
            <span class="float-right">from ${{ number_format((float) $h->price) }} / night</span>
            @if (!empty($h->address))
                <br><small class="text-muted">{{ $h->address }}</small>
            @endif
            <br><small><a href="{{ hotel_url($h) }}" target="_blank">View hotel details</a></small>
        </label>
    </div>
@endforeach
