@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang sửa danh mục - Admin\CategoryController::edit()/update(). Biến: $category (dữ liệu cũ để điền sẵn). --}}

<div class="container add-user">
    <h2>Chỉnh sửa danh mục</h2>
    <hr>
    <form action="{{ url('admin/categories/editCategory/' . $category->id) }}" method="post">
@csrf
        @include('admin.categories._form', ['category' => $category])
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/categories') }}" class="btn btn-secondary">Quay lại</a>
    </form>
</div>
@endsection
