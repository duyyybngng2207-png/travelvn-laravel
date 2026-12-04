@extends('admin.layout')

@section('content')
{{-- [VIEW] Danh sách địa điểm (thành phố) - Admin\PlaceController::index(), cũng là trang mở đầu sau khi đăng nhập admin.
Đầu trang có form "Crawl địa điểm từ KAYAK" (-> crawler/brand/place). Biến: $places_list, $pagination_links, $offset. --}}

<h2>Danh sách địa điểm</h2>
<hr>
@include('admin.partials.crawl_form', [
        'action'      => 'crawler/brand/place',
        'label'       => 'Crawl địa điểm (thành phố) từ KAYAK',
        'placeholder' => 'https://www.kayak.com/Phu-Quoc-Hotels.54054.hotel.ksp',
        'hint'        => 'Chỉ nhận link trang khách sạn theo thành phố dạng <code>Tên-Thành-Phố-Hotels.&lt;id&gt;.hotel.ksp</code> trên kayak.com. '
                    . 'Quốc gia được tự xác định từ trang nguồn (chưa có thì tự tạo). '
                    . 'Crawl lại cùng link sẽ cập nhật địa chỉ, ảnh, nội dung; giữ nguyên tên, slug, số sao và trạng thái nổi bật.',
    ])

<a href="{{ url('admin/places/add') }}" class="btn btn-success mb-3">Thêm mới địa điểm</a>

<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
    <thead>
        <tr>
            <th>STT</th>
            <th>Ảnh</th>
            <th class="text-start">Tên địa điểm / Slug</th>
            <th>Quốc gia</th>
            <th class="text-start">Địa chỉ</th>
            <th>Sao</th>
            <th>Nổi bật</th>
            <th>Nguồn</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @if ($places_list->isEmpty())
            <tr><td colspan="9" class="text-muted py-4">Chưa có địa điểm nào.</td></tr>
        @endif

        @foreach ($places_list as $key => $item)
            @php
$img = upload_url('places', $item->image);
@endphp
            <tr>
                <th>{{ $offset + $key + 1 }}</th>
                <td>
                    @if ($img !== '')
                        <img src="{{ $img }}" alt="" width="80" class="rounded">
                    @else
                        <span class="text-muted small">Chưa có ảnh</span>
                    @endif
                </td>
                <td class="text-start">
                    <strong>{{ $item->name }}</strong>
                    <br><small class="text-muted">{{ (string) $item->slug }}</small>
                </td>
                <td>{!! $item->country_name !== null ? e($item->country_name) : '<span class="text-danger">Chưa có quốc gia</span>' !!}</td>
                <td class="text-start">{{ $item->address }}</td>
                <td>{!! !empty($item->rating) ? '<span class="text-warning">' . str_repeat('★', (int) $item->rating) . '</span>' : '-' !!}</td>
                <td>{!! $item->is_featured ? '<span class="badge bg-warning">Nổi bật</span>' : '' !!}</td>
                <td>{!! admin_source_badge($item->crawler_href ?? NULL) !!}</td>
                <td class="text-nowrap">
                    <a href="{{ url('admin/places/editPlace/' . $item->id) }}" class="btn btn-warning btn-sm">Sửa</a>
                    <form action="{{ url('admin/places/deletePlace/' . $item->id) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa địa điểm này?');">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
</div>

<div class="mt-3">
    {{ $pagination_links }}
</div>
@endsection
