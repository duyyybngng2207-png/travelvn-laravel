@extends('admin.layout')

@section('content')
{{-- [VIEW] Form sửa khách sạn - Admin\HotelController::edit()/update().
Biến: $hotel, $places_list, $albums_text / $amenities_text / $faqs_text (JSON trong DB đã đổi thành từng dòng). --}}
@php
/**
 * @var object $hotel
 * @var array  $places_list
 * @var string $albums_text     albums (JSON) đã đổi thành mỗi dòng 1 URL
 * @var string $amenities_text  amenities (JSON) đã đổi thành mỗi dòng 1 tiện ích
 * @var string $faqs_text       faqs (JSON) đã đổi thành từng cặp dòng: câu hỏi / câu trả lời
 */
$trending = session()->hasOldInput()
    ? (old('is_trending') === '1')
    : ($hotel->is_trending == 1);
$image_url = upload_url('hotels', $hotel->image);
@endphp
<div class="container add-user">
    <h2>Chỉnh sửa khách sạn</h2>
    <hr>
    {{-- Form có upload ảnh (multipart) - gửi POST về chính trang này, controller kiểm tra rồi lưu --}}
    <form action="{{ url('admin/hotels/editHotel/' . $hotel->id) }}" method="post" enctype="multipart/form-data">
@csrf

        <h5 class="mt-2 mb-3 text-primary">Thông tin chung</h5>
        <div class="row">
            <div class="col-md-6 pb-3">
                <label for="name" class="form-label">Tên khách sạn <span class="text-danger">*</span></label>
                <input type="text" name="name" id="name" class="form-control" maxlength="255"
                       value="{{ old('name', $hotel->name) }}">
                @error('name')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6 pb-3">
                <label for="slug" class="form-label">Slug</label>
                <input type="text" name="slug" id="slug" class="form-control" maxlength="255"
                       value="{{ old('slug', $hotel->slug) }}">
                <small class="text-muted">Đổi slug sẽ làm đổi đường dẫn khách sạn. Để trống sẽ tạo lại từ tên.</small>
                @error('slug')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 pb-3">
                <label for="place_id" class="form-label">Thuộc địa điểm</label>
                <select name="place_id" id="place_id" class="form-select">
                    <option value="">-- Không thuộc địa điểm nào --</option>
                    @foreach ($places_list as $place)
                        <option value="{{ $place->id }}" @selected(old('place_id', (($hotel->place_id == $place->id)) ? (string) $place->id : '') == (string) $place->id)>
                            {{ $place->name }}
                        </option>
                    @endforeach
                </select>
                @error('place_id')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5 pb-3">
                <label for="address" class="form-label">Địa chỉ</label>
                <input type="text" name="address" id="address" class="form-control" maxlength="255"
                       value="{{ old('address', $hotel->address) }}">
                @error('address')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3 pb-3">
                <label for="phone" class="form-label">Số điện thoại</label>
                <input type="text" name="phone" id="phone" class="form-control" maxlength="20"
                       value="{{ old('phone', $hotel->phone) }}">
                @error('phone')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
        </div>

        <h5 class="mt-2 mb-3 text-primary">Giá &amp; đánh giá</h5>
        <div class="row">
            <div class="col-md-3 pb-3">
                <label for="price" class="form-label">Giá từ / đêm ($) <span class="text-danger">*</span></label>
                <input type="number" name="price" id="price" class="form-control" min="0" step="1"
                       value="{{ old('price', $hotel->price) }}">
                @error('price')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3 pb-3">
                <label for="rating" class="form-label">Số sao</label>
                <select name="rating" id="rating" class="form-select">
                    <option value="">-- Chưa đánh giá --</option>
                    @for ($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}" @selected(old('rating', (($hotel->rating == $i)) ? (string) $i : '') == (string) $i)>{{ $i }} sao</option>
                    @endfor
                </select>
                @error('rating')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3 pb-3">
                <label for="rating_count" class="form-label">Số lượt đánh giá</label>
                <input type="number" name="rating_count" id="rating_count" class="form-control" min="0" step="1"
                       value="{{ old('rating_count', $hotel->rating_count) }}">
                @error('rating_count')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3 pb-3">
                <div class="form-check mt-md-4 pt-md-2">
                    <input type="checkbox" class="form-check-input" name="is_trending" id="is_trending" value="1"
                           {{ $trending ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_trending">Hiện ở mục "trending now" trang chủ</label>
                </div>
            </div>
        </div>

        <h5 class="mt-2 mb-3 text-primary">Hình ảnh</h5>
        <div class="row">
            <div class="col-md-6 pb-3">
                <label for="image" class="form-label">Ảnh tải lên</label>
                <input type="file" name="image" id="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted d-block">Không chọn file mới thì giữ ảnh cũ. JPG, PNG, WEBP, tối đa 2MB.</small>
                @error('image')<div class="text-danger">{{ $message }}</div>@enderror
                @if ($image_url !== '')
                    <img src="{{ $image_url }}" alt="" style="width:120px; margin-top:10px;" class="rounded border">
                @endif
            </div>
            <div class="col-md-6 pb-3">
                <label for="thumbnail" class="form-label">Ảnh đại diện (URL)</label>
                <input type="url" name="thumbnail" id="thumbnail" class="form-control" maxlength="255" placeholder="https://..."
                       value="{{ old('thumbnail', $hotel->thumbnail) }}">
                @error('thumbnail')<div class="text-danger">{{ $message }}</div>@enderror
                @if (!empty($hotel->thumbnail))
                    <img src="{{ $hotel->thumbnail }}" alt="" style="width:120px; margin-top:10px;" class="rounded border" referrerpolicy="no-referrer">
                @endif
            </div>
            <div class="col-12 pb-3">
                <label for="albums" class="form-label">Album ảnh (mỗi dòng 1 URL ảnh)</label>
                <textarea name="albums" id="albums" rows="4" class="form-control">{{ old('albums', $albums_text) }}</textarea>
                @error('albums')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
        </div>

        <h5 class="mt-2 mb-3 text-primary">Nội dung</h5>
        <div class="row">
            <div class="col-12 pb-3">
                <label for="description" class="form-label">Mô tả</label>
                <textarea name="description" id="description" rows="5" class="form-control">{{ old('description', $hotel->description) }}</textarea>
                @error('description')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6 pb-3">
                <label for="amenities" class="form-label">Tiện ích (mỗi dòng 1 tiện ích)</label>
                <textarea name="amenities" id="amenities" rows="6" class="form-control">{{ old('amenities', $amenities_text) }}</textarea>
                @error('amenities')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6 pb-3">
                <label for="faqs" class="form-label">Câu hỏi thường gặp</label>
                <textarea name="faqs" id="faqs" rows="12" class="form-control">{{ old('faqs', $faqs_text) }}</textarea>
                @error('faqs')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
        </div>

        <h5 class="mt-2 mb-3 text-primary">Nguồn dữ liệu</h5>
        <div class="row">
            <div class="col-12 pb-3">
                <label for="crawler_href" class="form-label">Link nguồn (crawler)</label>
                <input type="url" name="crawler_href" id="crawler_href" class="form-control" maxlength="255" placeholder="https://www.kayak.com/..."
                       value="{{ old('crawler_href', $hotel->crawler_href) }}">
                @error('crawler_href')<div class="text-danger">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 pb-3 text-muted small">
                Tạo lúc: {{ date('d/m/Y H:i', strtotime($hotel->created_at)) }}
                @if (!empty($hotel->updated_at))
                    &middot; Cập nhật lần cuối: {{ date('d/m/Y H:i', strtotime($hotel->updated_at)) }}
                @endif
            </div>
        </div>

        <button type="submit" class="btn btn-success">Xác nhận</button>
        <a href="{{ url('admin/hotels') }}" class="btn btn-secondary">Quay lại</a>
    </form>
</div>
@endsection
