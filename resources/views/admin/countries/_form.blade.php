{{-- [VIEW] Các ô nhập dùng chung cho form thêm / sửa quốc gia (tên, slug, mã, châu lục, ảnh, nội dung, nổi bật). --}}
@php
/**
 * Các trường form quốc gia, dùng chung cho add.php và editCountry.php.
 * @var object|null $country          NULL khi thêm mới
 * @var array       $continents_list
 */
$v = function ($field, $default = '') use ($country) {
    return old($field, $country ? (string) $country->$field : $default);
};
$featured = session()->hasOldInput()
    ? (old('is_featured') === '1')
    : ($country && $country->is_featured == 1);
$image_url = $country ? upload_url('countries', $country->image) : '';
@endphp
<h5 class="mt-2 mb-3 text-primary">Thông tin chung</h5>
<div class="row">
    <div class="col-md-6 pb-3">
        <label for="name" class="form-label">Tên quốc gia <span class="text-danger">*</span></label>
        <input type="text" name="name" id="name" class="form-control" maxlength="255" value="{{ $v('name') }}">
        @error('name')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 pb-3">
        <label for="slug" class="form-label">Slug</label>
        <input type="text" name="slug" id="slug" class="form-control" maxlength="255" value="{{ $v('slug') }}">
        <small class="text-muted">{!! $country ? 'Đổi slug sẽ làm đổi đường dẫn country/&lt;slug&gt;. Để trống sẽ tạo lại từ tên.' : 'Để trống sẽ tự tạo từ tên. Trùng sẽ tự thêm -2, -3...' !!}</small>
        @error('slug')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 pb-3">
        <label for="code" class="form-label">Mã quốc gia (ISO 2 chữ)</label>
        <input type="text" name="code" id="code" class="form-control text-uppercase" maxlength="2" placeholder="VN" value="{{ $v('code') }}">
        @error('code')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-5 pb-3">
        <label for="continent_id" class="form-label">Châu lục</label>
        <select name="continent_id" id="continent_id" class="form-select">
            <option value="">-- Chưa chọn (không hiện ở trang chủ) --</option>
            @foreach ($continents_list as $continent)
                <option value="{{ $continent->id }}" @selected(old('continent_id', ($country && $country->continent_id == $continent->id) ? (string) $continent->id : '') == (string) $continent->id)>
                    {{ $continent->name }}
                </option>
            @endforeach
        </select>
        @error('continent_id')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 pb-3">
        <div class="form-check mt-md-4 pt-md-2">
            <input type="checkbox" class="form-check-input" name="is_featured" id="is_featured" value="1" {{ $featured ? 'checked' : '' }}>
            <label class="form-check-label" for="is_featured">Quốc gia nổi bật (ưu tiên ở trang chủ)</label>
        </div>
    </div>
</div>

<h5 class="mt-2 mb-3 text-primary">Hình ảnh</h5>
<div class="row">
    <div class="col-md-6 pb-3">
        <label for="image" class="form-label">Ảnh</label>
        <input type="file" name="image" id="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        <small class="text-muted d-block">{{ $country ? 'Không chọn file mới thì giữ ảnh cũ. ' : '' }}JPG, PNG, WEBP, tối đa 2MB. Chưa có ảnh thì site dùng ảnh thành phố đầu tiên.</small>
        @error('image')<div class="text-danger">{{ $message }}</div>@enderror
        <img id="previewImage" src="{{ $image_url }}" alt="" class="rounded border mt-2"
             style="width:160px;{{ $image_url === '' ? 'display:none;' : '' }}">
    </div>
</div>

<h5 class="mt-2 mb-3 text-primary">Nội dung</h5>
<div class="row">
    <div class="col-12 pb-3">
        <label for="content" class="form-label">Giới thiệu</label>
        <textarea name="content" id="content" rows="8" class="form-control">{{ $v('content') }}</textarea>
        @error('content')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

@if ($country && (!empty($country->crawler_href) || !empty($country->crawler_credit)))
    <h5 class="mt-2 mb-3 text-primary">Nguồn dữ liệu</h5>
    <div class="alert alert-info">
        <div><strong>Link gốc:</strong> <a href="{{ $country->crawler_href }}" target="_blank" rel="noopener noreferrer">{{ $country->crawler_href }}</a></div>
        <div><strong>Ghi nguồn (hiện trên site):</strong> {{ (string) $country->crawler_credit }}</div>
        <small>Crawl lại cùng link sẽ cập nhật châu lục, ảnh, nội dung; giữ nguyên tên, slug, mã và trạng thái nổi bật.</small>
    </div>
@endif

<script>
document.getElementById('image').addEventListener('change', function () {
    var img = document.getElementById('previewImage'), file = this.files[0];
    if (!file) { return; }
    var reader = new FileReader();
    reader.onload = function (e) { img.src = e.target.result; img.style.display = 'block'; };
    reader.readAsDataURL(file);
});
@if (!$country)
// Tự điền slug theo tên khi người dùng chưa tự sửa ô slug
(function () {
    var name = document.getElementById('name'), slug = document.getElementById('slug'), touched = slug.value !== '';
    function createSlug(s) {
        return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd')
            .replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-').replace(/-+/g, '-');
    }
    slug.addEventListener('input', function () { touched = slug.value !== ''; });
    name.addEventListener('input', function () { if (!touched) { slug.value = createSlug(name.value); } });
})();
@endif
</script>
