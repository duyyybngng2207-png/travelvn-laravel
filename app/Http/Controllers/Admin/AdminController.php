<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Lớp cha của các controller trang quản trị: gom các hàm mà controller admin nào cũng cần.
 * Quyền admin được kiểm tra ở middleware 'admin' (routes/web.php), không kiểm tra ở đây.
 */
abstract class AdminController extends Controller
{
    // Số bản ghi mỗi trang danh sách
    protected const PER_PAGE = 10;

    // Luật kiểm tra ô upload ảnh: không bắt buộc, chỉ JPG/PNG/WEBP, tối đa 2MB
    protected const IMAGE_RULE = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048';

    /**
     * Biến phân trang cho view danh sách:
     *   pagination_links: HTML các nút trang (giao diện Bootstrap 5)
     *   offset: số bản ghi đứng trước trang này -> view đánh số thứ tự STT
     */
    protected function pageData(LengthAwarePaginator $paginator): array
    {
        return [
            'pagination_links' => $paginator->links(),
            'offset' => ($paginator->currentPage() - 1) * $paginator->perPage(),
        ];
    }

    /**
     * Phân trang cho danh sách đã lấy sẵn bằng LIMIT/OFFSET (các truy vấn có thống kê như withStats()).
     */
    protected function paginateRows(Collection $rows, int $total, int $page): LengthAwarePaginator
    {
        return new LengthAwarePaginator($rows, $total, static::PER_PAGE, $page, [
            'path' => request()->url(),
        ]);
    }

    /** Số trang hiện tại (?page=2), luôn >= 1. */
    protected function currentPage(Request $request): int
    {
        return max(1, (int) $request->query('page', 1));
    }

    /**
     * Lưu ảnh upload vào public/uploads/<folder>/ với tên ngẫu nhiên.
     * Trả tên file để lưu DB, hoặc NULL khi không chọn file.
     */
    protected function storeImage(Request $request, string $folder): ?string
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        // Tên ngẫu nhiên: tránh trùng và tránh ký tự lạ làm hỏng URL
        $name = Str::random(32) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move(public_path("uploads/{$folder}"), $name);

        return $name;
    }

    /** Xoá 1 file ảnh trong public/uploads/<folder>/ (basename chống xoá file ngoài thư mục). */
    protected function deleteImage(string $folder, ?string $file): void
    {
        $file = basename((string) $file);
        $path = public_path("uploads/{$folder}/{$file}");

        if ($file !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    /** Slug nhập tay, để trống thì tạo từ $text; trùng thì tự thêm -2, -3... */
    protected function makeSlug(Request $request, string $table, string $text, int $ignoreId = 0): string
    {
        $input = trim((string) $request->input('slug'));

        return unique_slug($table, $input !== '' ? $input : $text, $ignoreId);
    }

    /**
     * Kiểm tra form admin, báo lỗi bằng tiếng Việt (trang khách dùng thông báo tiếng Anh mặc định).
     * Sai -> Laravel tự quay lại form, giữ dữ liệu cũ (old()) và lỗi (@error) để view hiện.
     *
     * @param array $attributes tên hiển thị của từng ô, vd ['name' => 'Tên địa điểm']
     */
    protected function validateForm(Request $request, array $rules, array $attributes, array $messages = []): array
    {
        return $request->validate($rules, $messages + [
            'required' => 'Vui lòng nhập :attribute',
            'max.string' => ':attribute tối đa :max ký tự',
            'max.file' => ':attribute tối đa :max KB',
            'min.string' => ':attribute tối thiểu :min ký tự',
            'integer' => ':attribute phải là số nguyên',
            'min.numeric' => ':attribute không được nhỏ hơn :min',
            'in' => ':attribute không hợp lệ',
            'exists' => ':attribute không tồn tại',
            'url' => ':attribute phải là một đường dẫn hợp lệ (bắt đầu bằng http:// hoặc https://)',
            'size.string' => ':attribute phải gồm đúng :size ký tự',
            'alpha' => ':attribute chỉ được chứa chữ cái',
            'regex' => ':attribute không đúng định dạng',
            'image' => ':attribute phải là file ảnh',
            'mimes' => ':attribute chỉ nhận file: :values',
        ], $attributes + ['image' => 'Ảnh', 'slug' => 'Slug']);
    }

    /** Lấy 1 ô form đã trim; để trống thì trả NULL (lưu NULL thay vì chuỗi rỗng). */
    protected function nullable(Request $request, string $field): ?string
    {
        $value = trim((string) $request->input($field));

        return $value === '' ? null : $value;
    }
}
