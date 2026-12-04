@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang thêm bài viết - Admin\PostController::create()/store(). Ô nhập nằm trong _form.blade.php. --}}

<div class="container add-user">
    <h2>Thêm mới bài viết</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/posts/add') }}" method="post" enctype="multipart/form-data">
@csrf
        @include('admin.posts._form', ['post' => NULL])
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/posts') }}" class="btn btn-secondary">Quay lại</a>
    </form>
</div>
@endsection
