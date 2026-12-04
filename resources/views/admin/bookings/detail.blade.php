@extends('admin.layout')

@section('content')
{{-- [VIEW] Chi tiết 1 đơn đặt lịch - Admin\BookingController::detail($id) (URL /admin/bookings/detail/<id>).
Biến: $booking (kèm tên địa điểm, khách sạn, giá đã chốt lúc đặt và giá hiện tại). --}}
@php
/** @var object $booking */
$statusMap   = [1 => 'Chờ xác nhận', 2 => 'Đã xác nhận', 3 => 'Đã hoàn thành'];
$statusClass = [1 => 'warning', 2 => 'info', 3 => 'success'];
@endphp
<div class="container">
    <h2>Chi tiết đặt lịch #{{ $booking->id }}</h2>
    <hr>

    <div class="row mb-4">
        <div class="col-6">
            <h5>Thông tin khách hàng</h5>
            <table class="table table-bordered">
                <tr>
                    <td><strong>Tên</strong></td>
                    <td>{{ $booking->guest_name }}</td>
                </tr>
                <tr>
                    <td><strong>Email</strong></td>
                    <td>{{ $booking->guest_email }}</td>
                </tr>
                <tr>
                    <td><strong>SĐT</strong></td>
                    <td>{{ $booking->guest_phone }}</td>
                </tr>
                <tr>
                    <td><strong>Ngày muốn đặt</strong></td>
                    <td>{{ date('d/m/Y H:i', strtotime($booking->booking_date)) }}</td>
                </tr>
                <tr>
                    <td><strong>Ngày gửi yêu cầu</strong></td>
                    <td>{{ date('d/m/Y H:i', strtotime($booking->created_at)) }}</td>
                </tr>
            </table>
        </div>

        <div class="col-6">
            <h5>Trạng thái</h5>
            <p>
                <span class="badge bg-{{ $statusClass[$booking->is_status] ?? 'secondary' }}">
                    {{ $statusMap[$booking->is_status] ?? 'Không rõ' }}
                </span>
            </p>
            <form action="{{ url('admin/bookings/updateStatus/' . $booking->id) }}" method="post">
@csrf
                <select name="is_status" class="form-control mb-2">
                    @foreach ($statusMap as $value => $label)
                        <option value="{{ $value }}" {{ ($booking->is_status == $value) ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </form>
        </div>
    </div>

    <h5>Địa điểm được đặt</h5>
    <table class="table table-bordered">
        <tr>
            <td><strong>Tên địa điểm</strong></td>
            <td>{{ $booking->place_name }}</td>
        </tr>
        <tr>
            <td><strong>Địa chỉ</strong></td>
            <td>{{ $booking->place_address }}</td>
        </tr>
        @php
if ($booking->place_price !== null): // chỉ booking cũ (trước khi bỏ giá địa điểm) mới có
@endphp
        <tr>
            <td><strong>Giá tour (lúc đặt)</strong></td>
            <td>${{ number_format($booking->place_price) }}</td>
        </tr>
        @endif
    </table>

    <h5>Khách sạn</h5>
    @if (!empty($booking->hotel_name))
        <table class="table table-bordered">
            <tr>
                <td><strong>Tên khách sạn</strong></td>
                <td>{{ $booking->hotel_name }}</td>
            </tr>
            <tr>
                <td><strong>Địa chỉ</strong></td>
                <td>{{ $booking->hotel_address }}</td>
            </tr>
            <tr>
                <td><strong>Hạng sao</strong></td>
                <td>{{ (int) $booking->hotel_rating > 0 ? str_repeat('★', (int) $booking->hotel_rating) : 'Chưa có' }}</td>
            </tr>
            <tr>
                <td><strong>Giá / đêm (lúc đặt)</strong></td>
                <td>
                    ${{ number_format((float) $booking->hotel_price) }}
                    @if ($booking->current_hotel_price !== null && (int) $booking->current_hotel_price !== (int) $booking->hotel_price)
                        <small class="text-muted">(giá hiện tại: ${{ number_format($booking->current_hotel_price) }})</small>
                    @endif
                </td>
            </tr>
            <tr>
                <td><strong>Số đêm</strong></td>
                <td>{{ (int) $booking->nights }}</td>
            </tr>
        </table>
    @else
        <p class="text-muted">Khách chỉ đặt tour, không kèm khách sạn.</p>
    @endif

    <h5>Tổng tiền</h5>
    @php
$has_hotel = $booking->hotel_price !== null; // giá chốt vẫn còn dù khách sạn đã bị xoá
@endphp
    <table class="table table-bordered">
        @if ($booking->place_price !== null)
        <tr>
            <td>Tour {{ $booking->place_name }}</td>
            <td class="text-end">${{ number_format((int) $booking->place_price) }}</td>
        </tr>
        @endif
        @if ($has_hotel)
            <tr>
                <td>
                    Khách sạn {{ $booking->hotel_name ?? "(đã bị xoá)" }}:
                    ${{ number_format((int) $booking->hotel_price) }} × {{ (int) $booking->nights }} đêm
                </td>
                <td class="text-end">${{ number_format((int) $booking->hotel_price * (int) $booking->nights) }}</td>
            </tr>
        @endif
        <tr class="table-warning">
            <td><strong>Tổng cộng</strong></td>
            <td class="text-end"><strong>${{ number_format((int) $booking->total_price) }}</strong></td>
        </tr>
    </table>

    <a href="{{ url('admin/bookings') }}" class="btn btn-primary">Quay lại</a>
</div>
@endsection
