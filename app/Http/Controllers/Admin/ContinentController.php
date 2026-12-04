<?php

namespace App\Http\Controllers\Admin;

use App\Models\Continent;
use Illuminate\Http\Request;

/**
 * /admin/continents: thêm / sửa / xoá châu lục (có upload ảnh vào uploads/continents/).
 */
class ContinentController extends AdminController
{
    private const FOLDER = 'continents';

    // Danh sách kèm thống kê (số quốc gia, thành phố, giá từ); hiện cả châu lục chưa có quốc gia
    public function index(Request $request)
    {
        $page = $this->currentPage($request);
        $rows = Continent::withStats(self::PER_PAGE, false, ($page - 1) * self::PER_PAGE);
        $continents = $this->paginateRows($rows, Continent::count(), $page);

        return view('admin.continents.list', ['continents_list' => $continents] + $this->pageData($continents));
    }

    public function create()
    {
        return view('admin.continents.add');
    }

    public function store(Request $request)
    {
        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'continents', $row['name']);
        $row['image'] = $this->storeImage($request, self::FOLDER);
        Continent::create($row);

        return redirect('admin/continents')->with('success', 'Thêm châu lục thành công!');
    }

    public function edit(int $id)
    {
        $continent = Continent::find($id);
        if (!$continent) {
            return redirect('admin/continents')->with('error', 'Châu lục không tồn tại');
        }

        return view('admin.continents.editContinent', ['continent' => $continent]);
    }

    public function update(Request $request, int $id)
    {
        $continent = Continent::find($id);
        if (!$continent) {
            return redirect('admin/continents')->with('error', 'Châu lục không tồn tại');
        }

        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'continents', $row['name'], $id);
        if ($image = $this->storeImage($request, self::FOLDER)) {
            $this->deleteImage(self::FOLDER, $continent->image);
            $row['image'] = $image;
        }
        $continent->update($row);

        return redirect('admin/continents')->with('success', 'Cập nhật châu lục thành công');
    }

    // Xoá (chỉ POST); không xoá khi còn quốc gia để quốc gia không bị mất châu lục mà không ai biết
    public function destroy(int $id)
    {
        $continent = Continent::find($id);
        if (!$continent) {
            return redirect('admin/continents')->with('error', 'Châu lục không tồn tại');
        }
        if ($continent->countries()->exists()) {
            return redirect('admin/continents')->with('error', 'Không thể xóa: châu lục này đang có quốc gia. Hãy chuyển các quốc gia sang châu lục khác trước.');
        }

        $continent->delete();
        $this->deleteImage(self::FOLDER, $continent->image);

        return redirect('admin/continents')->with('success', 'Đã xóa châu lục');
    }

    private function validateRequest(Request $request): void
    {
        $this->validateForm($request, [
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer',
            'content' => 'nullable|string',
            'image' => self::IMAGE_RULE,
        ], ['name' => 'Tên châu lục', 'sort_order' => 'Thứ tự', 'content' => 'Nội dung']);
    }

    private function formData(Request $request): array
    {
        return [
            'name' => trim((string) $request->input('name')),
            'sort_order' => (int) $request->input('sort_order'),   // thứ tự hiện trên trang chủ
            'content' => $this->nullable($request, 'content'),
        ];
    }
}
