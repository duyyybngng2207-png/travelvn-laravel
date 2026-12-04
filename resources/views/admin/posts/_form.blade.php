{{-- [VIEW] Các ô nhập dùng chung cho form thêm / sửa bài viết (tiêu đề, slug, ảnh, nội dung, trạng thái đăng) + thông tin nguồn crawl. --}}
@php
/**
 * Các trường form bài viết, dùng chung cho add.php và editPost.php.
 * @var object|null $post          NULL khi thêm mới
 */
$v = function ($field) use ($post) {
    return old($field, $post ? (string) $post->$field : '');
};
// Thêm mới: mặc định "đăng ngay"; gửi lỗi thì giữ lựa chọn vừa chọn
$published = session()->hasOldInput()
    ? (old('is_published') === '1')
    : ($post ? $post->is_published == 1 : TRUE);
$image_url = $post ? upload_url('posts', $post->image) : '';
@endphp
<h5 class="mt-2 mb-3 text-primary">Thông tin chung</h5>
<div class="row">
    <div class="col-md-7 pb-3">
        <label for="title" class="form-label">Tiêu đề <span class="text-danger">*</span></label>
        <input type="text" name="title" id="title" class="form-control" maxlength="255" value="{{ $v('title') }}">
        @error('title')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-5 pb-3">
        <label for="slug" class="form-label">Slug</label>
        <input type="text" name="slug" id="slug" class="form-control" maxlength="255" value="{{ $v('slug') }}">
        <small class="text-muted">{{ $post ? 'Đổi slug sẽ làm đổi đường dẫn bài viết.' : 'Để trống sẽ tự tạo từ tiêu đề.' }}</small>
        @error('slug')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<h5 class="mt-2 mb-3 text-primary">Nội dung</h5>
<div class="row">
    <div class="col-12 pb-3">
        <label for="content" class="form-label">Nội dung <span class="text-danger">*</span></label>
        <textarea name="content" id="content" rows="14" class="form-control">{{ $v('content') }}</textarea>
        <small class="text-muted">Xuống dòng sẽ được giữ nguyên khi hiển thị.</small>
        @error('content')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<h5 class="mt-2 mb-3 text-primary">Ảnh &amp; trạng thái</h5>
<div class="row">
    <div class="col-md-6 pb-3">
        <label for="image" class="form-label">Ảnh đại diện</label>
        <input type="file" name="image" id="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        <small class="text-muted d-block">{{ $post ? 'Không chọn file mới thì giữ ảnh cũ. ' : '' }}JPG, PNG, WEBP, tối đa 2MB.</small>
        @error('image')<div class="text-danger">{{ $message }}</div>@enderror
        <img id="previewImage" src="{{ $image_url }}" alt="" class="rounded border mt-2"
             style="width:160px;{{ $image_url === '' ? 'display:none;' : '' }}">
    </div>
    <div class="col-md-6 pb-3">
        <div class="form-check mt-md-4 pt-md-2">
            <input type="checkbox" class="form-check-input" name="is_published" id="is_published" value="1" {{ $published ? 'checked' : '' }}>
            <label class="form-check-label" for="is_published">Đăng ngay (bỏ tích để lưu nháp)</label>
        </div>
    </div>
</div>

@if ($post && (!empty($post->crawler_href) || !empty($post->crawler_credit)))
    <h5 class="mt-2 mb-3 text-primary">Nguồn dữ liệu</h5>
    <div class="alert alert-info">
        <div><strong>Link gốc:</strong> <a href="{{ $post->crawler_href }}" target="_blank" rel="noopener noreferrer">{{ $post->crawler_href }}</a></div>
        <div><strong>Ghi nguồn (hiện trên site):</strong> {{ (string) $post->crawler_credit }}</div>
        <small>Nội dung theo giấy phép CC BY-SA: được biên tập, nhưng phải giữ ghi nguồn. Crawl lại cùng link sẽ ghi đè nội dung đã sửa.</small>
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
@if (!$post)
(function () {
    var title = document.getElementById('title'), slug = document.getElementById('slug'), touched = slug.value !== '';
    function createSlug(s) {
        return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd')
            .replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-').replace(/-+/g, '-');
    }
    slug.addEventListener('input', function () { touched = slug.value !== ''; });
    title.addEventListener('input', function () { if (!touched) { slug.value = createSlug(title.value); } });
})();
@endif
</script>
