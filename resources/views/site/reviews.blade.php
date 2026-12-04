@extends('site.layout')

@section('content')
{{-- [VIEW] Form viết đánh giá /review/<id>-<slug> - ReviewController::show()/store(). Chỉ email có đơn "Đã hoàn thành" ở khách sạn này mới gửi được.
Có ô ẩn "website" làm bẫy chống bot. Biến: $hotel. --}}
@php
/** @var object $hotel  khách sạn được đánh giá (getHotelDetail, kèm place_name) */
$image = hotel_image_url($hotel, 'images/listing_hotel.jpg');
@endphp

<div class="home">
    <div class="home_background parallax-window" data-parallax="scroll" data-image-src="{{ asset('images/single_background.jpg') }}"></div>
    <div class="home_content">
        <div class="home_title">reviews</div>
    </div>
</div>

<!-- Phần thân: tách khỏi banner, chia 2 khung (khách sạn | form) -->
<div class="listing page_body">
    <div class="container">
        <div class="row">

            {{-- ---- Cột trái: thẻ khách sạn được đánh giá ---- --}}
            <div class="col-lg-5 mb-4">
                <div class="info_card">
                    <img src="{{ $image }}" alt="{{ $hotel->name }}" class="info_card_image" referrerpolicy="no-referrer">
                    <div class="info_card_body">
                        <h3 class="info_card_title">{{ $hotel->name }}</h3>
                        @if (!empty($hotel->address))
                            <p class="info_card_text">{{ $hotel->address }}</p>
                        @endif
                        @if (!empty($hotel->place_name))
                            <p class="info_card_text">{{ $hotel->place_name }}</p>
                        @endif
                        <a href="{{ hotel_url($hotel) }}" class="info_card_link">&larr; See hotel details</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="form_card">
                <h4 class="form_card_title">Share your experience</h4>
                <p class="form_card_note">Only guests who have completed a stay at this hotel are eligible to leave a review. Please use the same email address you used for your booking.</p>

                {{-- Gửi thành công -> controller đặt flash 'success' rồi redirect về đây --}}
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                {{-- Form POST về chính review/<id>-<slug> -> ReviewController::show()/store() kiểm tra rồi lưu (chờ duyệt) --}}
                <form action="{{ review_url($hotel) }}" method="post">
@csrf

                    {{-- BẪY CHỐNG BOT: ô "website" bị đẩy ra ngoài màn hình, người thật không thấy nên để trống; bot điền vào -> bị bỏ qua --}}
                    <div style="position:absolute; left:-9999px;" aria-hidden="true">
                        <label for="website">Website</label>
                        <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="mb-3">
                        <label for="name">Full name</label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}">
                        @error('name')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    {{-- Email phải trùng email lúc đặt lịch (có đơn "Đã hoàn thành") - kiểm tra ở ReviewController::store() (rule kiểm tra email) --}}
                    <div class="mb-3">
                        <label for="email">Email used to book the appointment</label>
                        <input type="text" name="email" id="email" class="form-control" value="{{ old('email') }}">
                        @error('email')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="rating">Rating</label>
                        <select name="rating" id="rating" class="form-control">
                            <option value="">-- Select star rating --</option>
                            {{-- 5 -> 1 sao; set_select() giữ lựa chọn cũ khi form lỗi --}}
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" @selected(old('rating') == (string) $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
                            @endfor
                        </select>
                        @error('rating')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="content">Content (minimum 10 characters)</label>
                        <textarea name="content" id="content" rows="5" class="form-control">{{ old('content') }}</textarea>
                        @error('content')<div class="text-danger">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-warning btn-lg">Submit review</button>
                </form>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
