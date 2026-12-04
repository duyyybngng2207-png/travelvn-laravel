@extends('site.layout')

@section('content')
{{-- [VIEW] Danh sách tin tức /news - BlogController::index(). Biến: $posts_list (6 bài/trang), $latest_posts (sidebar), $page, $total_pages. --}}

<div class="home">
    <div class="home_background parallax-window" data-parallax="scroll" data-image-src="{{ asset('images/blog_background.jpg') }}"></div>
    <div class="home_content">
        <div class="home_title">news</div>
    </div>
</div>

<div class="blog page_body">
    <div class="container">
        <div class="row">

            <!-- Danh sách bài viết -->
            <div class="col-lg-8">
                <div class="blog_post_container">

                    @if ($posts_list->isEmpty())
                        <p>There are no posts yet.</p>
                    @endif

                    @foreach ($posts_list as $item)
                        @php
$image = upload_url('posts', $item->image, 'images/blog_1.jpg');
                        $time  = strtotime($item->created_at);
                        $link  = post_url($item);
@endphp
                        <div class="blog_post">
                            <div class="blog_post_image">
                                <img src="{{ $image }}" alt="{{ $item->title }}">
                                <div class="blog_post_date d-flex flex-column align-items-center justify-content-center">
                                    <div class="blog_post_day">{{ date('d', $time) }}</div>
                                    <div class="blog_post_month">{{ date('M, Y', $time) }}</div>
                                </div>
                            </div>
                            <div class="blog_post_title"><a href="{{ $link }}">{{ $item->title }}</a></div>
                            @if (!empty($item->author_name))
                                <div class="blog_post_author"><i class="fa fa-user"></i> by {{ $item->author_name }}</div>
                            @endif
                            <div class="blog_post_text">
                                <p>{{ mb_strimwidth(strip_tags((string) $item->content), 0, 300, '...', 'UTF-8') }}</p>
                            </div>
                            <div class="blog_post_link"><a href="{{ $link }}">read more</a></div>
                        </div>
                    @endforeach

                </div>

                <div class="mt-4">
                    @include('site.partials.news_pagination')
                </div>
            </div>

            <!-- Thanh bên -->
            <div class="col-lg-4 sidebar_col">
                @include('site.partials.latest_posts', ['latest_posts' => $latest_posts])
            </div>

        </div>
    </div>
</div>
@endsection
