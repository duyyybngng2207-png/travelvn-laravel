<?php

namespace App\Http\Controllers\Admin;

use App\Models\Hotel;
use App\Models\Place;
use Illuminate\Http\Request;

/**
 * /admin/hotels: thêm / sửa / xoá khách sạn.
 *
 * Các cột albums / amenities / faqs lưu JSON. Trên form nhập mỗi dòng 1 mục;
 * faqs nhập câu hỏi 1 dòng + câu trả lời ở dòng ngay dưới. Controller tự đổi qua lại với JSON:
 *   DB (JSON) --jsonToLines--> textarea      textarea --linesToJson--> DB (JSON)
 */
class HotelController extends AdminController
{
    private const FOLDER = 'hotels';

    public function index()
    {
        $hotels = Hotel::query()
            ->select('hotels.*', 'places.name AS place_name', 'countries.name AS country_name')
            ->leftJoin('places', 'places.id', '=', 'hotels.place_id')
            ->leftJoin('countries', 'countries.id', '=', 'places.country_id')
            ->orderBy('hotels.id')    // thứ tự cố định để phân trang không lặp / sót
            ->paginate(self::PER_PAGE);

        return view('admin.hotels.list', ['hotels_list' => $hotels] + $this->pageData($hotels));
    }

    public function create()
    {
        return view('admin.hotels.add', ['places_list' => Place::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'hotels', $row['name']);
        $row['image'] = $this->storeImage($request, self::FOLDER);
        Hotel::create($row);

        return redirect('admin/hotels')->with('success', 'Thêm khách sạn thành công!');
    }

    public function edit(int $id)
    {
        $hotel = Hotel::find($id);
        if (!$hotel) {
            return redirect('admin/hotels')->with('error', 'Khách sạn không tồn tại');
        }

        return view('admin.hotels.editHotel', [
            'hotel' => $hotel,
            'places_list' => Place::orderBy('name')->get(),
            // JSON trong DB -> từng dòng để hiện lên textarea
            'albums_text' => $this->jsonToLines($hotel->albums),
            'amenities_text' => $this->jsonToLines($hotel->amenities),
            'faqs_text' => $this->faqsToLines($hotel->faqs),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $hotel = Hotel::find($id);
        if (!$hotel) {
            return redirect('admin/hotels')->with('error', 'Khách sạn không tồn tại');
        }

        $this->validateRequest($request);

        $row = $this->formData($request);
        $row['slug'] = $this->makeSlug($request, 'hotels', $row['name'], $id);
        if ($image = $this->storeImage($request, self::FOLDER)) {
            $this->deleteImage(self::FOLDER, $hotel->image);
            $row['image'] = $image;
        }
        $hotel->update($row);

        return redirect('admin/hotels')->with('success', 'Cập nhật khách sạn thành công!');
    }

    public function destroy(int $id)
    {
        $hotel = Hotel::find($id);
        if (!$hotel) {
            return redirect('admin/hotels')->with('error', 'Khách sạn không tồn tại');
        }

        $hotel->delete();
        $this->deleteImage(self::FOLDER, $hotel->image);

        return redirect('admin/hotels')->with('success', 'Đã xóa khách sạn thành công');
    }

    /* ------------------------------------------------------------------ */

    private function validateRequest(Request $request): void
    {
        $this->validateForm($request, [
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'place_id' => 'nullable|integer|exists:places,id',   // không bắt buộc, nhưng chọn thì phải tồn tại
            'address' => 'nullable|string|max:255',
            // Số điện thoại: chỉ chữ số và các ký tự + - ( ) . khoảng trắng
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s().]*$/'],
            'price' => 'required|integer|min:0',
            'rating' => 'nullable|in:1,2,3,4,5',
            'rating_count' => 'nullable|integer|min:0',
            'thumbnail' => 'nullable|url|max:255',
            'crawler_href' => 'nullable|url|max:255',
            'description' => 'nullable|string',
            'albums' => 'nullable|string',
            'amenities' => 'nullable|string',
            'faqs' => ['nullable', 'string', function ($attribute, $value, $fail) {
                // Các dòng đi theo cặp câu hỏi / câu trả lời -> số dòng phải chẵn
                $lines = $this->splitLines($value);
                if (count($lines) % 2 !== 0) {
                    $fail('Câu hỏi "' . end($lines) . '" chưa có câu trả lời (câu trả lời viết ở dòng ngay dưới câu hỏi)');
                }
            }],
            'image' => self::IMAGE_RULE,
        ], [
            'name' => 'Tên khách sạn', 'place_id' => 'Địa điểm', 'address' => 'Địa chỉ', 'phone' => 'Số điện thoại',
            'price' => 'Giá', 'rating' => 'Số sao', 'rating_count' => 'Số lượt đánh giá',
            'thumbnail' => 'Ảnh đại diện (URL)', 'crawler_href' => 'Link nguồn', 'description' => 'Mô tả',
            'albums' => 'Album ảnh', 'amenities' => 'Tiện ích', 'faqs' => 'Câu hỏi thường gặp',
        ]);
    }

    /** Dữ liệu form -> đúng kiểu cột (chuỗi rỗng -> NULL, danh sách -> JSON). */
    private function formData(Request $request): array
    {
        $int = fn ($field) => ($v = $this->nullable($request, $field)) === null ? null : (int) $v;

        return [
            'name' => trim((string) $request->input('name')),
            'place_id' => $int('place_id'),
            'address' => $this->nullable($request, 'address'),
            'phone' => $this->nullable($request, 'phone'),
            'price' => (int) $request->input('price'),
            'rating' => $int('rating'),
            'rating_count' => $int('rating_count'),
            'thumbnail' => $this->nullable($request, 'thumbnail'),
            'crawler_href' => $this->nullable($request, 'crawler_href'),
            'description' => $this->nullable($request, 'description'),
            'albums' => $this->linesToJson($request->input('albums')),
            'amenities' => $this->linesToJson($request->input('amenities')),
            'faqs' => $this->linesToFaqs($request->input('faqs')),
            'is_trending' => $request->input('is_trending') === '1' ? 1 : 0,   // hiện ở "Trending now"
        ];
    }

    /* ----- Chuyển đổi danh sách <-> JSON ----- */

    // Tách textarea thành các dòng, bỏ khoảng trắng 2 đầu và dòng trống
    private function splitLines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text)), 'strlen'));
    }

    /** Mỗi dòng 1 mục -> JSON array (rỗng -> NULL). */
    private function linesToJson(?string $text): ?string
    {
        $items = $this->splitLines($text);

        return $items ? json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    }

    /** JSON array -> mỗi dòng 1 mục. Phần tử dạng object (album crawler {url, caption}) -> lấy url / name. */
    private function jsonToLines(?string $json): string
    {
        $items = json_decode((string) $json, true);
        if (!is_array($items)) {
            return (string) $json;   // dữ liệu cũ không phải JSON: hiện nguyên văn
        }

        return implode("\n", array_map(
            fn ($item) => is_array($item) ? ($item['url'] ?? $item['name'] ?? json_encode($item)) : $item,
            $items
        ));
    }

    /** Textarea -> JSON [{question, answer}] (cùng định dạng crawler). */
    private function linesToFaqs(?string $text): ?string
    {
        $faqs = [];
        foreach (array_chunk($this->splitLines($text), 2) as $pair) {
            $faqs[] = ['question' => $pair[0], 'answer' => $pair[1] ?? ''];
        }

        return $faqs ? json_encode($faqs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    }

    /** JSON [{question, answer}] -> "Câu hỏi\nCâu trả lời", các cặp cách nhau 1 dòng trống. */
    private function faqsToLines(?string $json): string
    {
        $faqs = json_decode((string) $json, true);
        if (!is_array($faqs)) {
            return (string) $json;
        }

        // Gộp xuống dòng bên trong mỗi câu thành 1 dòng để không lệch cặp
        $oneLine = fn ($s) => trim(preg_replace('/\s+/u', ' ', (string) $s));

        return implode("\n\n", array_map(
            fn ($faq) => $oneLine($faq['question'] ?? '') . "\n" . $oneLine($faq['answer'] ?? ''),
            $faqs
        ));
    }
}
