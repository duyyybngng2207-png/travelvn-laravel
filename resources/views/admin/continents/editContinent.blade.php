@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang sửa châu lục - Admin\ContinentController::edit()/update(). Biến: $continent. --}}

<div class="container add-user">
    <h2>Chỉnh sửa châu lục</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/continents/editContinent/' . $continent->id) }}" method="post" enctype="multipart/form-data">
@csrf
        @include('admin.continents._form', ['continent' => $continent])
        <div class="text-muted small mb-3">
            Tạo lúc: {{ date('d/m/Y H:i', strtotime($continent->created_at)) }}
            @if (!empty($continent->updated_at))
                &middot; Cập nhật lần cuối: {{ date('d/m/Y H:i', strtotime($continent->updated_at)) }}
            @endif
        </div>
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/continents') }}" class="btn btn-secondary">Quay lại</a>
        <a href="{{ continent_url($continent) }}" target="_blank" class="btn btn-outline-primary">Xem trên site</a>
    </form>
</div>
@endsection
