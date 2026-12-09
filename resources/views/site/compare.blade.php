@extends('site.layout')

@section('content')
{{-- [VIEW] Trang so sánh khách sạn /compare?hotels=5,7 - CompareController::index().
Biến: $rows (App\Services\HotelComparison::build), $category_labels, $amenity_names.
Nút "Remove" do public/js/compare.js xử lý (xoá khỏi danh sách đã chọn rồi tải lại trang). --}}
@php
/** @var array $rows */
/** @var array $category_labels */
/** @var array $amenity_names */
$best = fn (array $row, string $key) => in_array($key, $row['best'], true) ? ' cmp_best' : '';
@endphp

<div class="home">
    <div class="home_background parallax-window" data-parallax="scroll" data-image-src="{{ asset('images/single_background.jpg') }}"></div>
    <div class="home_content">
        <div class="home_title">Compare</div>
    </div>
</div>

<div class="listing page_body">
    <div class="container">
        <div class="single_listing compare_page" id="compare_page" data-ids="{{ implode(',', array_map(fn ($r) => $r['hotel']->id, $rows)) }}">

            <div class="d-flex flex-wrap align-items-center mb-4">
                <h1 class="hotel_title mb-0">Compare hotels</h1>
                @if ($rows)
                    <button type="button" class="btn btn-link ml-auto compare_clear">Clear all</button>
                @endif
            </div>

            @if (!$rows)
                {{-- Chưa chọn khách sạn nào --}}
                <div class="compare_empty">
                    <i class="fa fa-balance-scale"></i>
                    <p>You have not picked any hotels to compare yet.</p>
                    <p>Open a destination or hotel page and press <strong>Compare</strong> next to the <strong>Book</strong> button
                        (up to {{ \App\Services\HotelComparison::MAX_HOTELS }} hotels).</p>
                    <a href="{{ url('/') }}" class="info_card_link">Browse destinations &rarr;</a>
                </div>
            @else
                @if (count($rows) === 1)
                    <div class="alert alert-info">Add at least one more hotel to see a side-by-side comparison of pros and cons.</div>
                @endif

                <div class="table-responsive">
                    <table class="table compare_table">
                        {{-- Ảnh + tên + nút --}}
                        <thead>
                            <tr>
                                <th class="cmp_label"></th>
                                @foreach ($rows as $r)
                                    @php $h = $r['hotel']; @endphp
                                    <th class="cmp_hotel">
                                        <button type="button" class="compare_remove" data-id="{{ $h->id }}" title="Remove from comparison">&times;</button>
                                        <a href="{{ hotel_url($h) }}"><img src="{{ hotel_image_url($h, 'images/trend_1.png') }}" alt="{{ $h->name }}"></a>
                                        <a href="{{ hotel_url($h) }}" class="cmp_name">{{ $h->name }}</a>
                                        @if ($h->place_name)
                                            <div class="cmp_place"><i class="fa fa-map-marker"></i> {{ $h->place_name }}</div>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Ưu điểm / nhược điểm: phần chính của trang nên đặt lên đầu --}}
                            <tr class="cmp_section"><th colspan="{{ count($rows) + 1 }}">Pros &amp; cons</th></tr>
                            <tr>
                                <th class="cmp_label">Pros</th>
                                @foreach ($rows as $r)
                                    <td>
                                        @forelse ($r['pros'] as $p)
                                            <div class="cmp_pro"><i class="fa fa-check-circle"></i> {{ $p }}</div>
                                        @empty
                                            <span class="cmp_none">No clear advantages found</span>
                                        @endforelse
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="cmp_label">Cons</th>
                                @foreach ($rows as $r)
                                    <td>
                                        @forelse ($r['cons'] as $c)
                                            <div class="cmp_con"><i class="fa fa-times-circle"></i> {{ $c }}</div>
                                        @empty
                                            <span class="cmp_none">No notable drawbacks found</span>
                                        @endforelse
                                    </td>
                                @endforeach
                            </tr>

                            {{-- Số liệu chính --}}
                            <tr class="cmp_section"><th colspan="{{ count($rows) + 1 }}">Overview</th></tr>
                            <tr>
                                <th class="cmp_label">Price / night</th>
                                @foreach ($rows as $r)
                                    <td class="{{ $best($r, 'price') }}">{{ $r['price'] > 0 ? 'From $' . number_format($r['price']) : 'Contact us' }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="cmp_label">Stars</th>
                                @foreach ($rows as $r)
                                    <td class="{{ $best($r, 'stars') }}">
                                        @if ($r['stars'] > 0)
                                            <div class="rating_r rating_r_{{ $r['stars'] }}"><i></i><i></i><i></i><i></i><i></i></div>
                                        @else
                                            <span class="cmp_none">Not rated</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="cmp_label">Guest score</th>
                                @foreach ($rows as $r)
                                    <td class="{{ $best($r, 'score') }}">
                                        @if ($r['score'] !== null)
                                            <strong>{{ number_format($r['score'], 1) }}</strong>/10
                                            @if ($r['label'] !== '') <span class="cmp_muted">{{ $r['label'] }}</span> @endif
                                            @if ($r['score_count'] > 0)
                                                <div class="cmp_muted">{{ number_format($r['score_count']) }} verified ratings</div>
                                            @endif
                                        @else
                                            <span class="cmp_none">No data</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            @foreach ($category_labels as $label)
                                <tr>
                                    <th class="cmp_label">{{ $label }}</th>
                                    @foreach ($rows as $r)
                                        <td class="{{ $best($r, 'category:' . $label) }}">
                                            @if (isset($r['categories'][$label]))
                                                @php
                                                    $s = $r['categories'][$label];
                                                    $pct = (int) round(max(0, min(10, $s)) * 10);
                                                @endphp
                                                {{-- Dùng @style thay vì style="...{{ }}..." để trình kiểm tra CSS của IDE không báo lỗi --}}
                                                <span class="cmp_bar"><span @style(["width: {$pct}%"])></span></span>
                                                {{ rtrim(rtrim(number_format($s, 1), '0'), '.') }}/10
                                            @else
                                                <span class="cmp_none">&ndash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <th class="cmp_label">TravelVN reviews</th>
                                @foreach ($rows as $r)
                                    <td>
                                        @if ($r['review_count'] > 0)
                                            {{ $r['review_avg'] }}/5 <span class="cmp_muted">({{ $r['review_count'] }})</span>
                                        @else
                                            <span class="cmp_none">No reviews yet</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="cmp_label">Address</th>
                                @foreach ($rows as $r)
                                    <td>{{ $r['hotel']->address ?: '–' }}</td>
                                @endforeach
                            </tr>

                            {{-- Tiện nghi chính: ✓ / ✗ --}}
                            <tr class="cmp_section"><th colspan="{{ count($rows) + 1 }}">Key amenities</th></tr>
                            @foreach ($amenity_names as $name)
                                <tr>
                                    <th class="cmp_label">{{ $name }}</th>
                                    @foreach ($rows as $r)
                                        <td class="text-center">
                                            @if ($r['amenities'][$name])
                                                <i class="fa fa-check cmp_yes" title="Available"></i>
                                            @else
                                                <i class="fa fa-minus cmp_no" title="Not listed"></i>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <th class="cmp_label">Total amenities</th>
                                @foreach ($rows as $r)
                                    <td class="text-center{{ $best($r, 'amenity_count') }}">{{ $r['amenity_count'] }}</td>
                                @endforeach
                            </tr>

                            {{-- Tóm tắt nhận xét của khách (KAYAK) --}}
                            <tr class="cmp_section"><th colspan="{{ count($rows) + 1 }}">What guests say</th></tr>
                            <tr>
                                <th class="cmp_label">Summary</th>
                                @foreach ($rows as $r)
                                    <td class="cmp_summary">{{ $r['summary'] !== '' ? \Illuminate\Support\Str::limit($r['summary'], 320) : '–' }}</td>
                                @endforeach
                            </tr>

                            {{-- Nút đặt --}}
                            <tr>
                                <th class="cmp_label"></th>
                                @foreach ($rows as $r)
                                    @php $h = $r['hotel']; @endphp
                                    <td class="text-center">
                                        @if ($h->place_slug)
                                            <div class="button book_button trans_200 d-inline-block"><a href="{{ hotel_book_url((object) ['slug' => $h->place_slug, 'id' => $h->place_id], $h) }}">book<span></span><span></span><span></span></a></div>
                                        @else
                                            <a href="{{ url('contact') }}">Contact us to book</a>
                                        @endif
                                        <div class="mt-2"><a href="{{ hotel_url($h) }}">View details</a></div>
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="cmp_muted mt-3 mb-0">
                    <span class="cmp_best_legend"></span> Best value in this comparison.
                    Pros &amp; cons are generated automatically from price, star rating, verified guest scores and listed amenities.
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
