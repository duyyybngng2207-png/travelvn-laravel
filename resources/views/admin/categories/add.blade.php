@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang thêm danh mục - Admin\CategoryController::create()/store(). Phần ô nhập nằm trong _form.blade.php (dùng chung với trang sửa). --}}
<div class="container add-user">
    <h2>Thêm mới danh mục</h2>
    <hr>
    <form action="{{ url('admin/categories/add') }}" method="post">
@csrf
        @include('admin.categories._form', ['category' => NULL])
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/categories') }}" class="btn btn-secondary">Quay lại</a>
    </form>
</div>
@endsection
