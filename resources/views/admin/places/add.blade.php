@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang thêm địa điểm - Admin\PlaceController::create()/store(). Ô nhập nằm trong _form.blade.php. Biến: $countries_list. --}}

<div class="container add-user">
    <h2>Thêm mới địa điểm</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/places/add') }}" method="post" enctype="multipart/form-data">
@csrf
        @include('admin.places._form', ['place' => NULL])
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/places') }}" class="btn btn-secondary">Quay lại</a>
    </form>
</div>
@endsection
