@extends('admin.layout')

@section('content')
{{-- [VIEW] Danh sách quốc gia - Admin\CountryController::index() (kèm form crawl quốc gia). Biến: $countries_list, $pagination_links, $offset. --}}

<h2>Danh sách quốc gia</h2>
<hr>
@include('admin.partials.crawl_form', [
        'action'      => 'crawler/brand/country',
        'label'       => 'Crawl quốc gia từ KAYAK',
        'placeholder' => 'https://www.kayak.com/Vietnam-Hotels.259.dc.html',
        'hint'        => 'Chỉ nhận link trang khách sạn theo quốc gia dạng <code>Tên-Quốc-Gia-Hotels.&lt;id&gt;.dc.html</code> trên kayak.com. '
                    . 'Lấy tên, châu lục, ảnh, nội dung. Quốc gia đã có (cùng link hoặc cùng slug) sẽ được cập nhật; giữ nguyên tên, slug, mã và trạng thái nổi bật. '
                    . 'Thành phố crawl riêng ở trang Địa điểm, quốc gia của thành phố được tự xác định.',
    ])

<a href="{{ url('admin/countries/add') }}" class="btn btn-success mb-3">Thêm mới quốc gia</a>

<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
    <thead>
        <tr>
            <th>STT</th>
            <th>Ảnh</th>
            <th class="text-start">Tên quốc gia / Slug</th>
            <th>Mã</th>
            <th>Châu lục</th>
            <th>Số thành phố</th>
            <th>Giá khách sạn từ</th>
            <th>Nổi bật</th>
            <th>Nguồn</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @if ($countries_list->isEmpty())
            <tr><td colspan="10" class="text-muted py-4">Chưa có quốc gia nào.</td></tr>
        @endif

        @foreach ($countries_list as $key => $item)
            @php
$img = upload_url($item->cover_folder, $item->cover_image);
@endphp
            <tr>
                <th>{{ $offset + $key + 1 }}</th>
                <td>
                    @if ($img !== '')
                        <img src="{{ $img }}" alt="" width="80" class="rounded"
                             {!! $item->cover_folder !== 'countries' ? 'style="opacity:.5" title="Chưa có ảnh quốc gia, đang dùng ảnh thành phố"' : '' !!}>
                    @else
                        <span class="text-muted small">Chưa có ảnh</span>
                    @endif
                </td>
                <td class="text-start">
                    <strong>{{ $item->name }}</strong>
                    <br><small class="text-muted">{{ (string) $item->slug }}</small>
                </td>
                <td>{!! $item->code !== null ? e($item->code) : '-' !!}</td>
                <td>{!! $item->continent_name !== null ? e($item->continent_name) : '<span class="text-danger">Chưa có</span>' !!}</td>
                <td><span class="badge bg-primary">{{ (int) $item->total_places }}</span></td>
                <td>{{ (int) $item->min_price > 0 ? '$' . number_format((float) $item->min_price) : '-' }}</td>
                <td>{!! $item->is_featured ? '<span class="badge bg-warning">Nổi bật</span>' : '' !!}</td>
                <td>{!! admin_source_badge($item->crawler_href ?? NULL) !!}</td>
                <td class="text-nowrap">
                    <a href="{{ url('admin/countries/editCountry/' . $item->id) }}" class="btn btn-warning btn-sm">Sửa</a>
                    <form action="{{ url('admin/countries/deleteCountry/' . $item->id) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa quốc gia này?');">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm" {!! (int) $item->total_places > 0 ? 'disabled title="Quốc gia đang có thành phố"' : '' !!}>Xóa</button>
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
