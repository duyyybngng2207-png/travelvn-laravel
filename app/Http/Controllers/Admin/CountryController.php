<?php

namespace App\Http\Controllers\Admin;

use App\Models\Continent;
use App\Models\Country;
use Illuminate\Http\Request;

/**
 * /admin/countries: thêm / sửa / xoá quốc gia (ô chọn châu lục + upload ảnh vào uploads/countries/).
 */
class CountryController extends AdminController
{
    private const FOLDER = 'countries';

    // Danh sách kèm số thành phố + giá thấp nhất; hiện cả quốc gia chưa có thành phố
    public function index(Request $request)
    {
        $page = $this->currentPage($request);
        $rows = Country::withStats(self::PER_PAGE, false, ($page - 1) * self::PER_PAGE);
        $countries = $this->paginateRows($rows, Country::count(), $page);

        return view('admin.countries.list', ['countries_list' => $countries] + $this->pageData($countries));
    }

    public function create()
    {
        return view('admin.countries.add', ['continents_list' => $this->continents()]);
    }

    public function store(Request $request)
    {
        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'countries', $row['name']);
        $row['image'] = $this->storeImage($request, self::FOLDER);
        Country::create($row);

        return redirect('admin/countries')->with('success', 'Thêm quốc gia thành công!');
    }

    public function edit(int $id)
    {
        $country = Country::withContinent()->where('countries.id', $id)->first();
        if (!$country) {
            return redirect('admin/countries')->with('error', 'Quốc gia không tồn tại');
        }

        return view('admin.countries.editCountry', ['country' => $country, 'continents_list' => $this->continents()]);
    }

    public function update(Request $request, int $id)
    {
        $country = Country::find($id);
        if (!$country) {
            return redirect('admin/countries')->with('error', 'Quốc gia không tồn tại');
        }

        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'countries', $row['name'], $id);
        if ($image = $this->storeImage($request, self::FOLDER)) {
            $this->deleteImage(self::FOLDER, $country->image);
            $row['image'] = $image;
        }
        $country->update($row);

        return redirect('admin/countries')->with('success', 'Cập nhật quốc gia thành công');
    }

    // Xoá (chỉ POST); không xoá khi còn thành phố
    public function destroy(int $id)
    {
        $country = Country::find($id);
        if (!$country) {
            return redirect('admin/countries')->with('error', 'Quốc gia không tồn tại');
        }
        if ($country->places()->exists()) {
            return redirect('admin/countries')->with('error', 'Không thể xóa: quốc gia này đang có thành phố. Hãy chuyển hoặc xóa các thành phố trước.');
        }

        $country->delete();
        $this->deleteImage(self::FOLDER, $country->image);

        return redirect('admin/countries')->with('success', 'Đã xóa quốc gia');
    }

    // Ô chọn châu lục: theo thứ tự admin đặt rồi theo tên
    private function continents()
    {
        return Continent::orderBy('sort_order')->orderBy('name')->get();
    }

    private function validateRequest(Request $request): void
    {
        $this->validateForm($request, [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'code' => 'nullable|alpha|size:2',                         // mã 2 chữ cái: VN, FR...
            'continent_id' => 'nullable|integer|exists:continents,id', // không bắt buộc, chọn thì phải tồn tại
            'content' => 'nullable|string',
            'image' => self::IMAGE_RULE,
        ], ['name' => 'Tên quốc gia', 'code' => 'Mã quốc gia', 'continent_id' => 'Châu lục', 'content' => 'Nội dung']);
    }

    private function formData(Request $request): array
    {
        $code = strtoupper((string) $this->nullable($request, 'code'));   // viết hoa: vn -> VN
        $continentId = (int) $request->input('continent_id');

        return [
            'name' => trim((string) $request->input('name')),
            'code' => $code === '' ? null : $code,
            'continent_id' => $continentId > 0 ? $continentId : null,
            'content' => $this->nullable($request, 'content'),
            'is_featured' => $request->input('is_featured') === '1' ? 1 : 0,
        ];
    }
}
