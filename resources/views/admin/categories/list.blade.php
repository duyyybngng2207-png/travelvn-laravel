@extends('admin.layout')

@section('content')
{{-- [VIEW] Danh sách danh mục - Admin\CategoryController::index(). Biến: $categories_list, $pagination_links, $offset. --}}

<h2>Danh sách danh mục</h2>
<hr>

<a href="{{ url('admin/categories/add') }}" class="btn btn-success mb-3">Thêm mới danh mục</a>

<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
    <thead>
        <tr>
            <th>STT</th>
            <th class="text-start">Tên danh mục / Slug</th>
            <th class="text-start">Mô tả</th>
            <th>Số địa điểm</th>
            <th>Giá khách sạn từ</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @if ($categories_list->isEmpty())
            <tr><td colspan="6" class="text-muted py-4">Chưa có danh mục nào.</td></tr>
        @endif

        @foreach ($categories_list as $key => $item)
            <tr>
                <th>{{ $offset + $key + 1 }}</th>
                <td class="text-start">
                    <strong>{{ $item->title }}</strong>
                    <br><small class="text-muted">{{ (string) $item->slug }}</small>
                </td>
                <td class="text-start small">{{ mb_strimwidth((string) $item->description, 0, 160, '...', 'UTF-8') }}</td>
                <td><span class="badge bg-primary">{{ (int) $item->total_places }}</span></td>
                <td>{{ (int) $item->min_price > 0 ? '$' . number_format((float) $item->min_price) : '-' }}</td>
                <td class="text-nowrap">
                    <a href="{{ url('admin/categories/editCategory/' . $item->id) }}" class="btn btn-warning btn-sm">Sửa</a>
                    <form action="{{ url('admin/categories/deleteCategory/' . $item->id) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa danh mục này?');">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm" {!! (int) $item->total_places > 0 ? 'disabled title="Danh mục đang có địa điểm"' : '' !!}>Xóa</button>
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
