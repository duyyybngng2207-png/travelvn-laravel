@extends('admin.layout')

@section('content')
{{-- [VIEW] Danh sách đánh giá - Admin\ReviewController::index(). Mỗi dòng có nút Duyệt / Bỏ duyệt (POST setApproval) và Xoá (POST deleteReview).
Chỉ đánh giá đã duyệt mới hiện ra trang công khai. Biến: $reviews_list, $pagination_links, $offset. --}}

<h2>Đánh giá của khách</h2>
<hr>

<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
    <thead>
        <tr>
            <th>STT</th>
            <th>Khách sạn</th>
            <th>Người gửi</th>
            <th>Email</th>
            <th>Sao</th>
            <th>Nội dung</th>
            <th>Ngày gửi</th>
            <th>Trạng thái</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @if ($reviews_list->isEmpty())
            <tr><td colspan="9" class="text-muted py-4">Chưa có đánh giá nào.</td></tr>
        @endif

        @foreach ($reviews_list as $key => $item)
            <tr>
                <th>{{ $offset + $key + 1 }}</th>
                <td>{!! $item->hotel_name !== null ? e($item->hotel_name) : '<span class="text-muted">(đã xoá)</span>' !!}</td>
                <td>{{ $item->name }}</td>
                <td>{{ $item->email }}</td>
                <td class="text-warning text-nowrap">{{ str_repeat('★', (int) $item->rating) }}</td>
                <td class="text-start">{{ mb_strimwidth((string) $item->content, 0, 120, '...', 'UTF-8') }}</td>
                <td>{{ date('d/m/Y', strtotime($item->created_at)) }}</td>
                <td>
                    @if ($item->is_approved)
                        <span class="badge bg-success">Đã duyệt</span>
                    @else
                        <span class="badge bg-secondary">Chờ duyệt</span>
                    @endif
                </td>
                <td class="text-nowrap">
                    <form action="{{ url('admin/reviews/setApproval/' . $item->id) }}" method="post" class="d-inline">
@csrf
                        <input type="hidden" name="is_approved" value="{{ $item->is_approved ? 0 : 1 }}">
                        <button type="submit" class="btn btn-sm {{ $item->is_approved ? 'btn-warning' : 'btn-success' }}">
                            {{ $item->is_approved ? 'Bỏ duyệt' : 'Duyệt' }}
                        </button>
                    </form>
                    <form action="{{ url('admin/reviews/deleteReview/' . $item->id) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa đánh giá này?');">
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
