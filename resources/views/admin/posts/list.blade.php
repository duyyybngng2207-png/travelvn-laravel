@extends('admin.layout')

@section('content')
{{-- [VIEW] Danh sách bài viết - Admin\PostController::index(). Đầu trang có form "Crawl bài viết từ blog KAYAK" (-> crawler/brand/post).
Biến: $posts_list (kèm author_name), $pagination_links, $offset. --}}

<h2>Danh sách bài viết</h2>
<hr>
@include('admin.partials.crawl_form', [
        'action'      => 'crawler/brand/post',
        'label'       => 'Crawl bài viết từ blog KAYAK',
        'placeholder' => 'https://www.kayak.com/news/christmas-markets-in-france/',
        'hint'        => 'Link 1 bài dạng <code>kayak.com/news/&lt;slug&gt;/</code>, hoặc link trang danh sách '
                    . '<code>kayak.com/news/</code> / <code>kayak.com/news/category/&lt;chuyên-mục&gt;/</code> để lấy '
                    . '6 bài mới nhất. Tác giả của bài được tự lưu (tên, ảnh, tiểu sử, mạng xã hội). '
                    . 'Crawl lại cùng link sẽ cập nhật nội dung, ảnh; giữ nguyên tiêu đề, slug và trạng thái đăng.',
    ])

<a href="{{ url('admin/posts/add') }}" class="btn btn-success mb-3">Thêm mới bài viết</a>

<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
    <thead>
        <tr>
            <th>STT</th>
            <th>Ảnh</th>
            <th class="text-start">Tiêu đề / Slug</th>
            <th class="text-start">Nội dung</th>
            <th>Trạng thái</th>
            <th>Nguồn</th>
            <th>Ngày tạo</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @if ($posts_list->isEmpty())
            <tr><td colspan="8" class="text-muted py-4">Chưa có bài viết nào.</td></tr>
        @endif

        @foreach ($posts_list as $key => $item)
            @php
$img = upload_url('posts', $item->image);
@endphp
            <tr>
                <th>{{ $offset + $key + 1 }}</th>
                <td>
                    @if ($img !== '')
                        <img src="{{ $img }}" alt="" width="80" class="rounded">
                    @else
                        <span class="text-muted small">Chưa có ảnh</span>
                    @endif
                </td>
                <td class="text-start">
                    <strong>{{ $item->title }}</strong>
                    @if (!empty($item->author_name))
                        <br><small><i class="bi bi-person"></i> {{ $item->author_name }}</small>
                    @endif
                    <br><small class="text-muted">{{ (string) $item->slug }}</small>
                </td>
                <td class="text-start small">{{ mb_strimwidth(trim(preg_replace('/\s+/u', ' ', (string) $item->content)), 0, 140, '...', 'UTF-8') }}</td>
                <td>
                    @if ($item->is_published)
                        <span class="badge bg-success">Đã đăng</span>
                    @else
                        <span class="badge bg-secondary">Nháp</span>
                    @endif
                </td>
                <td>{!! admin_source_badge($item->crawler_href ?? NULL) !!}</td>
                <td>{{ date('d/m/Y', strtotime($item->created_at)) }}</td>
                <td class="text-nowrap">
                    <a href="{{ url('admin/posts/editPost/' . $item->id) }}" class="btn btn-warning btn-sm">Sửa</a>
                    <form action="{{ url('admin/posts/deletePost/' . $item->id) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa bài viết này?');">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
</div>

<div class="mt-3">
    {{ $pagination_links }}
</div>
@endsection
