@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang sửa địa điểm - Admin\PlaceController::edit()/update(). Biến: $place, $countries_list. --}}

<div class="container add-user">
    <h2>Chỉnh sửa địa điểm</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/places/editPlace/' . $place->id) }}" method="post" enctype="multipart/form-data">
@csrf
        @include('admin.places._form', ['place' => $place])
        <div class="text-muted small mb-3">
            Tạo lúc: {{ date('d/m/Y H:i', strtotime($place->created_at)) }}
            @if (!empty($place->updated_at))
                &middot; Cập nhật lần cuối: {{ date('d/m/Y H:i', strtotime($place->updated_at)) }}
            @endif
        </div>
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/places') }}" class="btn btn-secondary">Quay lại</a>
        <a href="{{ place_url($place) }}" target="_blank" class="btn btn-outline-primary">Xem trên site</a>
    </form>
</div>
@endsection
