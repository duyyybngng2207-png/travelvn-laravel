@extends('admin.layout')

@section('content')
{{-- [VIEW] Danh sách đơn đặt lịch - Admin\BookingController::index() (URL /admin/bookings).
Mỗi dòng có ô chọn trạng thái (POST tới admin/bookings/updateStatus/<id>) và nút xoá (POST deleteBooking).
Biến: $bookings_list, $pagination_links, $offset, $auto_completed (số đơn vừa tự chuyển "Đã hoàn thành"). --}}

@php
// Số trạng thái trong DB (bookings.is_status) -> chữ hiển thị và màu nhãn Bootstrap
$statusMap   = [1 => 'Chờ xác nhận', 2 => 'Đã xác nhận', 3 => 'Đã hoàn thành'];
$statusClass = [1 => 'warning', 2 => 'info', 3 => 'success'];
@endphp

<h2>Danh sách đặt lịch</h2>
<hr>

{{-- Thông báo khi vừa có đơn tự chuyển sang "Đã hoàn thành" (Booking::autoCompletePast) --}}
@if (!empty($auto_completed))
    <div class="alert alert-info">
        Đã tự động chuyển {{ (int) $auto_completed }} lịch "Đã xác nhận" đến ngày đi sang "Đã hoàn thành".
    </div>
@endif

<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
    <thead>
        <tr>
            <th>STT</th>
            <th>Địa điểm</th>
            <th>Khách sạn</th>
            <th>Tên khách</th>
            <th>Email</th>
            <th>SĐT</th>
            <th>Ngày đặt</th>
            <th>Tổng tiền</th>
            <th>Trạng thái</th>
            <th>Cập nhật trạng thái</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @if ($bookings_list->isEmpty())
            <tr><td colspan="11" class="text-muted py-4">Chưa có lịch đặt nào.</td></tr>
        @endif

        {{-- Mỗi đơn 1 dòng; số thứ tự = offset phân trang + vị trí trong trang --}}
        @foreach ($bookings_list as $key => $item)
            <tr>
                <td>{{ $offset + $key + 1 }}</td>
                <td>{{ $item->place_name }}</td>
                <td>
                    {{-- Có khách sạn -> tên + số đêm; không có -> đơn "chỉ tour" --}}
                    @if (!empty($item->hotel_name))
                        {{ $item->hotel_name }}
                        <br><small class="text-muted">{{ (int) $item->nights }} đêm</small>
                    @else
                        <span class="text-muted">Chỉ tour</span>
                    @endif
                </td>
                <td>{{ $item->guest_name }}</td>
                <td>{{ $item->guest_email }}</td>
                <td>{{ $item->guest_phone }}</td>
                <td>{{ date('d/m/Y H:i', strtotime($item->booking_date)) }}</td>
                <td><strong>${{ number_format((int) $item->total_price) }}</strong></td>
                <td>
                    <span class="badge bg-{{ $statusClass[$item->is_status] ?? 'secondary' }}">
                        {{ $statusMap[$item->is_status] ?? 'Không rõ' }}
                    </span>
                </td>
                <td>
                    {{-- Đổi trạng thái: chọn rồi bấm Lưu -> POST is_status tới Admin\BookingController::updateStatus($id) --}}
                    <form action="{{ url('admin/bookings/updateStatus/' . $item->id) }}" method="post" class="d-flex gap-1">
@csrf
                        <select name="is_status" class="form-select form-select-sm">
                            @foreach ($statusMap as $value => $label)
                                <option value="{{ $value }}" {{ ($item->is_status == $value) ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Lưu</button>
                    </form>
                </td>
                <td>
                    <a href="{{ url('admin/bookings/detail/' . $item->id) }}" class="btn btn-info btn-sm">Chi tiết</a>
                    {{-- Nút xoá: form POST + hộp xác nhận confirm() của trình duyệt --}}
                    <form action="{{ url('admin/bookings/deleteBooking/' . $item->id) }}" method="post" class="d-inline" onsubmit="return confirm('Xóa lịch đặt này?');">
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
