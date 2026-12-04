@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang thêm quốc gia - Admin\CountryController::create()/store(). Ô nhập nằm trong _form.blade.php. --}}

<div class="container add-user">
    <h2>Thêm mới quốc gia</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/countries/add') }}" method="post" enctype="multipart/form-data">
@csrf
        @include('admin.countries._form', ['country' => NULL])
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/countries') }}" class="btn btn-secondary">Quay lại</a>
    </form>
</div>
@endsection
