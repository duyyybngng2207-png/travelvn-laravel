@extends('admin.layout')

@section('content')
{{-- [VIEW] Danh sách khách sạn - Admin\HotelController::index() (URL /admin/hotels).
Đầu trang có form "Crawl khách sạn từ KAYAK" (crawl_form.blade.php -> crawler/brand). Biến: $hotels_list, $pagination_links, $offset. --}}

<h2>Danh sách khách sạn</h2>
<hr>

@include('admin.partials.crawl_form', [
    'label' => 'Crawl khách sạn từ KAYAK',
    'hint'  => 'Chỉ nhận link trang chi tiết khách sạn trên kayak.com. Crawl lại cùng khách sạn sẽ cập nhật bản ghi cũ (giữ ảnh tải lên và trạng thái trending).',
])

<a href="{{ url('admin/hotels/add') }}" class="btn btn-success mb-3">Thêm mới khách sạn</a>

<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
    <thead>
        <tr>
            <th>STT</th>
            <th>Ảnh</th>
            <th class="text-start">Tên khách sạn / Slug</th>
            <th>Địa điểm</th>
            <th class="text-start">Địa chỉ / SĐT</th>
            <th>Giá</th>
            <th>Đánh giá</th>
            <th>Trending</th>
            <th>Nguồn</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @if ($hotels_list->isEmpty())
            <tr><td colspan="10" class="text-muted py-4">Chưa có khách sạn nào.</td></tr>
        @endif

        @foreach ($hotels_list as $key => $item)
            @php
// Ưu tiên ảnh tải lên, không có thì dùng ảnh đại diện (URL, thường từ crawler)
            $img = upload_url('hotels', $item->image);
            if ($img === '' && !empty($item->thumbnail)) {
                $img = $item->thumbnail;
            }
@endphp
            <tr>
                <th>{{ $offset + $key + 1 }}</th>
                <td>
                    @if ($img !== '')
                        <img src="{{ $img }}" alt="" width="80" class="rounded" referrerpolicy="no-referrer">
                    @else
                        <span class="text-muted small">Chưa có ảnh</span>
                    @endif
                </td>
                <td class="text-start">
                    <strong>{{ $item->name }}</strong>
                    <br><small class="text-muted">{{ $item->slug }}</small>
                </td>
                <td>
                    {!! $item->place_name !== null ? e($item->place_name) : '<span class="text-muted">Không thuộc địa điểm nào</span>' !!}
                    @if (!empty($item->country_name))
                        <br><small class="text-muted">{{ $item->country_name }}</small>
                    @endif
                </td>
                <td class="text-start">
                    {{ $item->address ?? '' }}
                    @if (!empty($item->phone))
                        <br><small><i class="bi bi-telephone"></i> {{ $item->phone }}</small>
                    @endif
                </td>
                <td>${{ number_format((float) $item->price) }}</td>
                <td>
                    @if (!empty($item->rating))
                        <span class="text-warning">{{ str_repeat('★', (int) $item->rating) }}</span>
                    @else
                        -
                    @endif
                    @if (!empty($item->rating_count))
                        <br><small class="text-muted">{{ number_format((int) $item->rating_count) }} lượt</small>
                    @endif
                </td>
                <td>{!! $item->is_trending ? '<span class="badge bg-warning">Trending</span>' : '' !!}</td>
                <td>
                    @if (!empty($item->crawler_href))
                        <a href="{{ $item->crawler_href }}" target="_blank" rel="noopener noreferrer" class="badge bg-info text-decoration-none">Crawler</a>
                    @else
                        <span class="badge bg-secondary">Thủ công</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    <a href="{{ url('admin/hotels/editHotel/' . $item->id) }}" class="btn btn-warning btn-sm">Sửa</a>
                    <form action="{{ url('admin/hotels/deleteHotel/' . $item->id) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa khách sạn này?');">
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
