@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang thêm châu lục - Admin\ContinentController::create()/store(). Ô nhập nằm trong _form.blade.php. --}}

<div class="container add-user">
    <h2>Thêm mới châu lục</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/continents/add') }}" method="post" enctype="multipart/form-data">
@csrf
        @include('admin.continents._form', ['continent' => NULL])
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/continents') }}" class="btn btn-secondary">Quay lại</a>
    </form>
</div>
@endsection
