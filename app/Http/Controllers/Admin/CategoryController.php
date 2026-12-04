<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use Illuminate\Http\Request;

/**
 * /admin/categories: thêm / sửa / xoá danh mục. Mẫu CRUD chung của khu admin:
 *   index   -> danh sách + phân trang
 *   create  -> form trống          store   -> kiểm tra -> lưu -> về danh sách
 *   edit    -> form có dữ liệu cũ  update  -> kiểm tra -> cập nhật -> về danh sách
 *   destroy -> chỉ nhận POST -> xoá -> về danh sách
 */
class CategoryController extends AdminController
{
    public function index(Request $request)
    {
        $page = $this->currentPage($request);
        $rows = Category::withStats(self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $categories = $this->paginateRows($rows, Category::count(), $page);

        return view('admin.categories.list', ['categories_list' => $categories] + $this->pageData($categories));
    }

    public function create()
    {
        return view('admin.categories.add');
    }

    public function store(Request $request)
    {
        $this->validateRequest($request);

        $title = trim((string) $request->input('title'));
        Category::create([
            'title' => $title,
            'slug' => $this->makeSlug($request, 'categories', $title),
            'description' => $this->nullable($request, 'description'),
        ]);

        return redirect('admin/categories')->with('success', 'Thêm danh mục thành công!');
    }

    public function edit(int $id)
    {
        $category = Category::find($id);
        if (!$category) {
            return redirect('admin/categories')->with('error', 'Danh mục không tồn tại');
        }

        return view('admin.categories.editCategory', ['category' => $category]);
    }

    public function update(Request $request, int $id)
    {
        $category = Category::find($id);
        if (!$category) {
            return redirect('admin/categories')->with('error', 'Danh mục không tồn tại');
        }

        $this->validateRequest($request);

        $title = trim((string) $request->input('title'));
        $category->update([
            'title' => $title,
            'slug' => $this->makeSlug($request, 'categories', $title, $id),   // bỏ qua chính nó khi so trùng
            'description' => $this->nullable($request, 'description'),
        ]);

        return redirect('admin/categories')->with('success', 'Cập nhật danh mục thành công');
    }

    // Không cho xoá danh mục còn địa điểm (tránh địa điểm trỏ tới danh mục không tồn tại)
    public function destroy(int $id)
    {
        $category = Category::find($id);
        if (!$category) {
            return redirect('admin/categories')->with('error', 'Danh mục không tồn tại');
        }
        if ($category->places()->exists()) {
            return redirect('admin/categories')->with('error', 'Không thể xóa: danh mục này đang có địa điểm. Hãy chuyển các địa điểm sang danh mục khác trước.');
        }

        $category->delete();

        return redirect('admin/categories')->with('success', 'Đã xóa danh mục');
    }

    private function validateRequest(Request $request): void
    {
        $this->validateForm($request, [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ], ['title' => 'Tên danh mục', 'description' => 'Mô tả']);
    }
}
