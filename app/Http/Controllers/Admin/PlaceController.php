<?php

namespace App\Http\Controllers\Admin;

use App\Models\Country;
use App\Models\Place;
use Illuminate\Http\Request;

/**
 * /admin/places (trang mở đầu sau khi đăng nhập): thêm / sửa / xoá địa điểm (thành phố).
 * Thành phố bắt buộc thuộc 1 quốc gia. category_id không còn hiện trên form: giữ nguyên giá trị cũ.
 */
class PlaceController extends AdminController
{
    private const FOLDER = 'places';

    public function index()
    {
        $places = Place::withDetails()->orderBy('places.id')->paginate(self::PER_PAGE);

        return view('admin.places.list', ['places_list' => $places] + $this->pageData($places));
    }

    public function create()
    {
        return view('admin.places.add', ['countries_list' => Country::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'places', $row['name']);
        $row['image'] = $this->storeImage($request, self::FOLDER);
        Place::create($row);

        return redirect('admin/places')->with('success', 'Thêm địa điểm thành công!');
    }

    public function edit(int $id)
    {
        $place = Place::withDetails()->where('places.id', $id)->first();
        if (!$place) {
            return redirect('admin/places')->with('error', 'Địa điểm không tồn tại');
        }

        return view('admin.places.editPlace', [
            'place' => $place,
            'countries_list' => Country::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $place = Place::find($id);
        if (!$place) {
            return redirect('admin/places')->with('error', 'Địa điểm không tồn tại');
        }

        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'places', $row['name'], $id);

        // Có ảnh mới -> dùng ảnh mới và xoá file cũ; không chọn -> giữ ảnh cũ
        if ($image = $this->storeImage($request, self::FOLDER)) {
            $this->deleteImage(self::FOLDER, $place->image);
            $row['image'] = $image;
        }
        $place->update($row);

        return redirect('admin/places')->with('success', 'Cập nhật địa điểm thành công');
    }

    // Xoá (chỉ POST); không xoá nếu đã có khách đặt lịch để không mất lịch sử đơn
    public function destroy(int $id)
    {
        $place = Place::find($id);
        if (!$place) {
            return redirect('admin/places')->with('error', 'Địa điểm không tồn tại');
        }
        if ($place->bookings()->exists()) {
            return redirect('admin/places')->with('error', 'Không thể xóa: địa điểm này đã có lượt đặt lịch');
        }

        $place->delete();
        $this->deleteImage(self::FOLDER, $place->image);

        return redirect('admin/places')->with('success', 'Đã xóa địa điểm thành công');
    }

    private function validateRequest(Request $request): void
    {
        $this->validateForm($request, [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'country_id' => 'required|integer|exists:countries,id',
            'address' => 'required|string|max:255',
            'rating' => 'nullable|in:1,2,3,4,5',
            'content' => 'nullable|string',
            'image' => self::IMAGE_RULE,
        ], [
            'name' => 'Tên địa điểm', 'country_id' => 'Quốc gia', 'address' => 'Địa chỉ',
            'rating' => 'Số sao', 'content' => 'Nội dung',
        ], ['country_id.required' => 'Vui lòng chọn quốc gia']);
    }

    // Gom dữ liệu form thành mảng lưu DB
    private function formData(Request $request): array
    {
        $rating = $this->nullable($request, 'rating');

        return [
            'name' => trim((string) $request->input('name')),
            'country_id' => (int) $request->input('country_id'),
            'address' => trim((string) $request->input('address')),
            'rating' => $rating === null ? null : (int) $rating,
            'content' => $this->nullable($request, 'content'),
            'is_featured' => $request->input('is_featured') === '1' ? 1 : 0,   // hiện ở slider trang chủ
        ];
    }
}
