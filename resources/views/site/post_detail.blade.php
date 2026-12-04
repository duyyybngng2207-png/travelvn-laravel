@extends('site.layout')

@section('content')
{{-- [VIEW] Chi tiết bài viết /news/<slug> - BlogController::detail(). Nội dung, khung tác giả, ghi nguồn. Biến: $post, $other_posts. --}}
@php
/**
 * @var object $post
 * @var array $other_posts
 */
$time = strtotime($post->created_at);
@endphp

<div class="home">
    <div class="home_background parallax-window" data-parallax="scroll" data-image-src="{{ asset('images/single_background.jpg') }}"></div>
    <div class="home_content">
        <div class="home_title">article</div>
    </div>
</div>

<div class="blog page_body">
    <div class="container">
        <div class="row">

            <div class="col-lg-8">
                <div class="blog_post_container">
                    <div class="blog_post">

                        <div class="post_detail_back"><a href="{{ url('news') }}">&larr; All news</a></div>

                        <h1 class="post_detail_title">{{ $post->title }}</h1>
                        {{-- Dòng meta: ngày đăng + tên tác giả (bấm nhảy xuống khung tác giả #post_author) --}}
                        <div class="post_detail_meta">
                            <i class="fa fa-calendar"></i> {{ date('d/m/Y', $time) }}
                            @if (!empty($post->author_name))
                                <span class="post_detail_meta_sep">&middot;</span>
                                <i class="fa fa-user"></i> <a href="#post_author">{{ $post->author_name }}</a>
                            @endif
                        </div>

                        {{-- Ảnh bìa: upload_url trả '' khi không có ảnh -> không in thẻ img --}}
                        @if (upload_url('posts', $post->image) !== '')
                            <div class="post_detail_image">
                                <img src="{{ upload_url('posts', $post->image) }}" alt="{{ $post->title }}">
                            </div>
                        @endif

                        {{-- Nội dung lưu dạng text thuần: html_escape chống chèn mã, nl2br đổi xuống dòng thành thẻ br --}}
                        <div class="post_detail_content">
                            {!! nl2br(e($post->content)) !!}
                        </div>
                        {{-- ---- Khung tác giả "Written by" (chỉ khi bài có tác giả) ---- --}}
                        @if (!empty($post->author_name))
                            @php
$author_avatar = upload_url('authors', $post->author_avatar);
                            $author_social = json_decode((string) $post->author_social_links, TRUE);
                            $author_social = is_array($author_social) ? $author_social : [];
                            // Icon Font Awesome 4.7 theo domain mạng xã hội, còn lại là website
                            $social_icon = function ($url) {
                                $host = strtolower((string) parse_url($url, PHP_URL_HOST));
                                foreach (['instagram' => 'fa-instagram', 'linkedin' => 'fa-linkedin', 'facebook' => 'fa-facebook',
                                          'twitter' => 'fa-twitter', 'x.com' => 'fa-twitter', 'youtube' => 'fa-youtube-play', 'pinterest' => 'fa-pinterest'] as $key => $icon) {
                                    if (strpos($host, $key) !== FALSE) {
                                        return $icon;
                                    }
                                }
                                return 'fa-globe';
                            };
@endphp
                            <div class="post_author" id="post_author">
                                <div class="post_author_avatar">
                                    @if ($author_avatar !== '')
                                        <img src="{{ $author_avatar }}" alt="{{ $post->author_name }}">
                                    @else
                                        <span>{{ mb_strtoupper(mb_substr($post->author_name, 0, 1)) }}</span>
                                    @endif
                                </div>
                                <div class="post_author_body">
                                    <div class="post_author_label">Written by</div>
                                    <div class="post_author_name">{{ $post->author_name }}</div>
                                    @if (!empty($post->author_job_title))
                                        <div class="post_author_job">{{ $post->author_job_title }}</div>
                                    @endif
                                    @if (!empty($post->author_bio))
                                        <p class="post_author_bio">{{ $post->author_bio }}</p>
                                    @endif
                                    @if ($author_social)
                                        <div class="post_author_social">
                                            @foreach ($author_social as $link)
                                                @if (is_string($link) && preg_match('#^https?://#i', $link))
                                                    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer nofollow" aria-label="{{ parse_url($link, PHP_URL_HOST) }}"><i class="fa {{ $social_icon($link) }}"></i></a>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                        @include('site.partials.source_credit', ['item' => $post])

                    </div>
                </div>
            </div>

            <div class="col-lg-4 sidebar_col">
                @include('site.partials.latest_posts', [
                    'latest_posts'  => $other_posts,
                    'sidebar_title' => 'Other posts'
                ])
            </div>

        </div>
    </div>
</div>
@endsection
