{{-- [VIEW] Khối "Latest posts" ở sidebar trang tin tức / chi tiết bài viết. Biến: $latest_posts, $sidebar_title. --}}

@php
$sidebar_title = isset($sidebar_title) ? $sidebar_title : 'Latest Posts';
@endphp
@if ($latest_posts->isNotEmpty())
    <div class="sidebar_latest_posts">
        <div class="sidebar_title">{{ $sidebar_title }}</div>
        <div class="latest_posts_container">
            <ul>
                @foreach ($latest_posts as $p)
                    @php
$p_image = upload_url('posts', $p->image, 'images/latest_1.jpg');
                    $p_link  = post_url($p);
@endphp
                    <li class="latest_post clearfix">
                        <div class="latest_post_image">
                            <a href="{{ $p_link }}"><img src="{{ $p_image }}" alt=""></a>
                        </div>
                        <div class="latest_post_content">
                            <div class="latest_post_title trans_200"><a href="{{ $p_link }}">{{ $p->title }}</a></div>
                            <div class="latest_post_meta">
                                <div class="latest_post_date trans_200"><a href="{{ $p_link }}">{{ date('d/m/Y', strtotime($p->created_at)) }}</a></div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endif