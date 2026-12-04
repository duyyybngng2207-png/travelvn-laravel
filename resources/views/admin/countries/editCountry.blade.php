@extends('admin.layout')

@section('content')
{{-- [VIEW] Trang sửa quốc gia - Admin\CountryController::edit()/update(). Biến: $country, $continents_list. --}}

<div class="container add-user">
    <h2>Chỉnh sửa quốc gia</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/countries/editCountry/' . $country->id) }}" method="post" enctype="multipart/form-data">
@csrf
        @include('admin.countries._form', ['country' => $country])
        <div class="text-muted small mb-3">
            Tạo lúc: {{ date('d/m/Y H:i', strtotime($country->created_at)) }}
            @if (!empty($country->updated_at))
                &middot; Cập nhật lần cuối: {{ date('d/m/Y H:i', strtotime($country->updated_at)) }}
            @endif
        </div>
        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/countries') }}" class="btn btn-secondary">Quay lại</a>
        <a href="{{ country_url($country) }}" target="_blank" class="btn btn-outline-primary">Xem trên site</a>
    </form>
</div>
@endsection
