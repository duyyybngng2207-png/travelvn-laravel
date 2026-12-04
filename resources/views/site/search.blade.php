@extends('site.layout')

@section('content')
{{-- [VIEW] Trang kết quả tìm kiếm /search?q=...&type=... - SearchController::index(). Biến: $q, $type (tab đang chọn), $items. --}}
@php
/** @var string $q */
/** @var string $type */
/** @var array $items */
$labels = ['places' => 'Places', 'hotels' => 'Hotels', 'news' => 'News', 'countries' => 'Countries'];
@endphp

<div class="home">
    <div class="home_background parallax-window" data-parallax="scroll" data-image-src="{{ asset('images/single_background.jpg') }}"></div>
    <div class="home_content">
        <div class="home_title">Search</div>
    </div>
</div>

<div class="listing page_body">
    <div class="container">

        <h4 class="mb-4">
            {{ $labels[$type] }} results for "{{ $q }}"
        </h4>

        {{-- 3 trường hợp: từ khoá quá ngắn / không có kết quả / có kết quả (lưới thẻ) --}}
        @if (mb_strlen($q) < 2)
            <p>Please enter at least 2 characters.</p>

        @elseif (empty($items))
            <p>No results found.</p>

        @else
            <div class="row">
                {{-- Mọi loại kết quả có cùng dạng {title, text, price, url, image} (SearchController::index đã chuẩn hoá) --}}
                @foreach ($items as $it)
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100">
                            @if (!empty($it['image']))
                                <img src="{{ $it['image'] }}" class="card-img-top" alt="" style="height:200px;object-fit:cover;">
                            @endif
                            <div class="card-body">
                                <h5 class="card-title">{{ $it['title'] }}</h5>
                                @if (!empty($it['text']))
                                    <p class="card-text">{{ $it['text'] }}</p>
                                @endif
                                {{-- Chỉ khách sạn có giá; loại khác price = null nên không hiện --}}
                                @if ($it['price'] !== null)
                                    <p class="card-text"><strong>Price: ${{ number_format($it['price']) }}</strong></p>
                                @endif
                            </div>
                            @if (!empty($it['url']))
                                <div class="card-footer bg-white border-0">
                                    <a href="{{ $it['url'] }}" class="btn btn-warning btn-sm">View details</a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</div>
@endsection
