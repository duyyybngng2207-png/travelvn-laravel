@extends('site.layout')

@section('content')
{{-- [VIEW] Trang châu lục /continent/<slug> - HomeController::continent(). Liệt kê các quốc gia đã có thành phố.
Biến: $continent, $countries_list. --}}

@php
$banner = upload_url('continents', $continent->image, 'images/about_background.jpg');
@endphp

<div class="home">
    <div class="home_background parallax-window" data-parallax="scroll" data-image-src="{{ $banner }}"></div>
    <div class="home_content">
        <div class="home_title">{{ $continent->name }}</div>
    </div>
</div>

<div class="offers page_body">
    <div class="container">

        @if ($countries_list->isEmpty())
            <div class="row">
                <div class="col text-center py-5">
                    <p>There are no destinations in this continent yet.</p>
                    <a href="{{ url('/') }}">&larr; Back to home page</a>
                </div>
            </div>
        @else
            <div class="row">
                <div class="col-lg-1 temp_col"></div>
                <div class="col-lg-11">
                    <div class="offers_sorting_container">
                        @php
$n = count($countries_list);
@endphp
                        <div class="result_pill">
                            <span class="result_pill_chip"><i class="fa fa-flag" aria-hidden="true"></i>{{ $n . ($n === 1 ? ' country' : ' countries') }}</span>
                            <span class="result_pill_sep">in</span>
                            <span class="result_pill_chip is_main"><i class="fa fa-globe" aria-hidden="true"></i>{{ $continent->name }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
                    <div class="offers_grid">
                        @include('site.partials.country_items', ['countries_list' => $countries_list])
                    </div>
                </div>
            </div>
        @endif

        @if (!empty($continent->content))
            <div class="row">
                <div class="col-lg-1 temp_col"></div>
                <div class="col-lg-11">
                    <div class="country_about">
                        <h2>About {{ $continent->name }}</h2>
                        <p>{!! nl2br(e($continent->content)) !!}</p>
                        @include('site.partials.source_credit', ['item' => $continent])
                    </div>
                </div>
            </div>
        @endif

    </div>
</div>
@endsection
