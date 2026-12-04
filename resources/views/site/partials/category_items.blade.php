{{-- [VIEW] Danh sách thẻ thành phố trên trang quốc gia. Dùng 2 nơi: lúc tải trang và khi lọc AJAX (HomeController::country trả HTML này trong JSON). --}}

@if ($places_list->isEmpty())
    <div class="offers_item offers_empty text-center py-5">
        <p>No locations match these filters.</p>
    </div>
@endif

@foreach ($places_list as $item)
    @php
$image  = upload_url('places', $item->image, 'images/offer_1.jpg');
    $rating = max(0, min(5, (int) $item->rating));
@endphp
    <div class="offers_item rating_{{ $rating }}">
        <div class="row">
            <div class="col-lg-1 temp_col"></div>
            <div class="col-lg-3 col-1680-4">
                <div class="offers_image_container">
                    <div class="offers_image_background" style="{!! css_bg($image) !!}"></div>
                    <div class="offer_name"><a href="{{ place_url($item) }}">{{ $item->name }}</a></div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="offers_content">
                    <div class="rating_r rating_r_{{ $rating }} offers_rating" data-rating="{{ $rating }}">
                        <i></i><i></i><i></i><i></i><i></i>
                    </div>
                    <p class="offers_text">{{ mb_strimwidth(strip_tags((string) $item->content), 0, 200, '...', 'UTF-8') }}</p>
                    <div class="offers_icons">
                        <ul class="offers_icons_list">
                            <li class="offers_icons_item"><img src="{{ asset('images/post.png') }}" alt=""></li>
                            <li class="offers_icons_item"><img src="{{ asset('images/compass.png') }}" alt=""></li>
                            <li class="offers_icons_item"><img src="{{ asset('images/bicycle.png') }}" alt=""></li>
                            <li class="offers_icons_item"><img src="{{ asset('images/sailboat.png') }}" alt=""></li>
                        </ul>
                    </div>
                    <div class="button book_button"><a href="{{ book_url($item) }}">book<span></span><span></span><span></span></a></div>
                </div>
            </div>
        </div>
    </div>
@endforeach
