@extends('site.layout')

@section('content')
{{-- [VIEW] Trang chi tiết thành phố /place/<slug> - HomeController::place(). Ảnh, nội dung, khách sạn gợi ý, đánh giá gộp của các khách sạn.
Biến: $place, $hotels, $reviews, $review_stats. --}}
@php
/** @var object $place 
 * @var array  $reviews
 * @var object $review_stats
*/
$image  = upload_url('places', $place->image, 'images/listing_hotel.jpg');
$rating = (int) $place->rating;
$avatars = ['review_1.jpg', 'review_2.jpg'];
@endphp

<!-- Banner -->
<div class="home">
    <div class="home_background parallax-window" data-parallax="scroll" data-image-src="{{ asset('images/single_background.jpg') }}"></div>
    <div class="home_content">
        <div class="home_title">{{ !empty($place->country_name) ? $place->country_name : 'Destination' }}</div>
    </div>
</div>

<!-- Chi tiết địa điểm -->
<div class="listing page_body">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                @include('site.partials.breadcrumb', ['crumbs' => [
                    !empty($place->continent_slug) ? ['label' => $place->continent_name, 'url' => continent_url((object) ['slug' => $place->continent_slug]), 'icon' => 'fa-globe'] : null,
                    !empty($place->country_slug)   ? ['label' => $place->country_name,   'url' => country_url((object) ['slug' => $place->country_slug]),     'icon' => 'fa-flag']  : null,
                    ['label' => $place->name, 'icon' => 'fa-map-marker'],
                ]])
                <div class="single_listing">

                    <div class="hotel_info">

                        <div class="hotel_title_container d-flex flex-lg-row flex-column">
                            <div class="hotel_title_content">
                                <h1 class="hotel_title">{{ $place->name }}</h1>
                                <div class="rating_r rating_r_{{ $rating }} hotel_rating">
                                    <i></i><i></i><i></i><i></i><i></i>
                                </div>
                                <div class="hotel_location">{{ $place->address }}</div>
                            </div>
                            <div class="hotel_title_button ml-lg-auto text-lg-right">
                                <div class="button book_button trans_200"><a href="{{ book_url($place) }}">book<span></span><span></span><span></span></a></div>
                            </div>
                        </div>

                        <div class="hotel_image">
                            <img src="{{ $image }}" alt="{{ $place->name }}">
                        </div>

                        <div class="hotel_info_text">
                            <p>{!! nl2br(e((string) $place->content)) !!}</p>
                            @include('site.partials.source_credit', ['item' => $place])
                        </div>

                        <div class="hotel_info_tags">
                            <ul class="hotel_icons_list">
                                <li class="hotel_icons_item"><img src="{{ asset('images/post.png') }}" alt=""></li>
                                <li class="hotel_icons_item"><img src="{{ asset('images/compass.png') }}" alt=""></li>
                                <li class="hotel_icons_item"><img src="{{ asset('images/bicycle.png') }}" alt=""></li>
                                <li class="hotel_icons_item"><img src="{{ asset('images/sailboat.png') }}" alt=""></li>
                            </ul>
                        </div>

                    </div>

                    @if ($hotels->isNotEmpty())
                    <!-- Khách sạn gợi ý thuộc địa điểm này -->
                    <div class="rooms suggested_hotels">
                        <div class="reviews_title mb-5">Suggested hotels in {{ $place->name }}</div>

                        @foreach ($hotels as $hotel)
                            @php
$hotel_image  = hotel_image_url($hotel, 'images/trend_1.png');
                            $hotel_rating = max(0, min(5, (int) $hotel->rating));
@endphp
                            <div class="room">
                                <div class="row">
                                    <div class="col-lg-2">
                                        <div class="room_image">
                                            <a href="{{ hotel_url($hotel) }}"><img src="{{ $hotel_image }}" alt="{{ $hotel->name }}"></a>
                                        </div>
                                    </div>
                                    <div class="col-lg-7">
                                        <div class="room_content">
                                            <div class="room_title"><a href="{{ hotel_url($hotel) }}">{{ $hotel->name }}</a></div>
                                            @if ($hotel_rating > 0)
                                                <div class="rating_r rating_r_{{ $hotel_rating }} mt-1">
                                                    <i></i><i></i><i></i><i></i><i></i>
                                                </div>
                                            @endif
                                            <div class="room_price">From ${{ number_format((float) $hotel->price) }} / night</div>
                                            @if (!empty($hotel->address))
                                                <div class="room_extra">{{ $hotel->address }}</div>
                                            @endif
                                            @if (!empty($hotel->is_trending))
                                                <div class="room_text">Trending</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-lg-3 text-lg-right">
                                        <div class="room_button">
                                            <div class="button book_button trans_200"><a href="{{ hotel_book_url($place, $hotel) }}">book<span></span><span></span><span></span></a></div>
                                            @include('site.partials.compare_button', ['hotel' => $hotel])
                                            <div class="mt-2"><a href="{{ hotel_url($hotel) }}">View details</a></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @endif

                    <div class="reviews">
                        <div class="reviews_title">
                            Reviews
                            @if ((int) $review_stats->total > 0)
                                <small class="text-muted" style="font-size:18px;">
                                    ({{ (int) $review_stats->total }} rating, average {{ number_format((float) $review_stats->avg_rating, 1) }}/5)
                                </small>
                            @endif
                        </div>

                        <div class="reviews_container">

                            @if ($reviews->isEmpty())
                                <p>There are no reviews for this location yet.</p>
                            @endif

                            @foreach ($reviews as $k => $rv)
                                <div class="review">
                                    <div class="row">
                                        <div class="col-lg-1">
                                            <div class="review_image">
                                                <img src="{{ asset('images/' . $avatars[$k % 2]) }}" alt="">
                                            </div>
                                        </div>
                                        <div class="col-lg-11">
                                            <div class="review_content">
                                                <div class="review_title_container">
                                                    <div class="review_title">{{ str_repeat('★', (int) $rv->rating) }}</div>
                                                    <div class="review_rating">{{ number_format((int) $rv->rating, 1) }}</div>
                                                </div>
                                                <div class="review_text">
                                                    <p>{!! nl2br(e($rv->content)) !!}</p>
                                                </div>
                                                <div class="review_name">
                                                    {{ $rv->name }}
                                                    {{-- Đánh giá viết cho khách sạn -> ghi rõ khách sạn nào --}}
                                                    &middot; <a href="{{ hotel_url((object) ['id' => $rv->hotel_id, 'slug' => $rv->hotel_slug, 'name' => $rv->hotel_name]) }}">{{ $rv->hotel_name }}</a>
                                                </div>
                                                <div class="review_date">{{ date('d/m/Y', strtotime($rv->created_at)) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                            <p class="mt-3 text-muted">Reviews are written for each hotel. Open a hotel above to write yours.</p>

                        </div>
                    </div>

                    <!-- Form đặt lịch sẽ nằm ở đây (bước tiếp theo) -->
                    <div class="rooms" id="booking"></div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
