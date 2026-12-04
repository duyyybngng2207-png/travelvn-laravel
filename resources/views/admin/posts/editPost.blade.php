@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang sửa bài viết - Admin\PostController::edit()/update(). Biến: $post. --}}

<div class="container add-user">
    <h2>Chỉnh sửa bài viết</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/posts/editPost/' . $post->id) }}" method="post" enctype="multipart/form-data">
@csrf
        @include('admin.posts._form', ['post' => $post])
        <div class="text-muted small mb-3">
            Tạo lúc: {{ date('d/m/Y H:i', strtotime($post->created_at)) }}
            @if (!empty($post->updated_at))
                &middot; Cập nhật lần cuối: {{ date('d/m/Y H:i', strtotime($post->updated_at)) }}
            @endif
        </div>
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/posts') }}" class="btn btn-secondary">Quay lại</a>
        @if ($post->is_published)
            <a href="{{ post_url($post) }}" target="_blank" class="btn btn-outline-primary">Xem trên site</a>
        @endif
    </form>
</div>
@endsection
