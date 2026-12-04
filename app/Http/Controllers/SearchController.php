<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Hotel;
use App\Models\Place;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

// Tìm kiếm trên site:
//   /search/suggest?q=...      -> suggest(): gợi ý khi đang gõ (AJAX từ js/site.js, trả JSON)
//   /search?q=...&type=hotels  -> index(): trang kết quả đầy đủ theo từng loại
class SearchController extends Controller
{
    public function suggest(Request $request)
    {
        if ($deny = $this->throttle('search_suggest', 30, 10, ['items' => []])) {
            return $deny;
        }

        $q = mb_substr(trim((string) $request->query('q')), 0, 100);

        // Từ khoá dưới 2 ký tự -> không tìm (quá chung chung)
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }

        // Cùng một từ khoá trong 60 giây thì lấy kết quả đã lưu, không truy vấn DB lại
        $items = Cache::remember('suggest_' . md5(mb_strtolower($q)), 60, function () use ($q) {
            $items = [];
            foreach (Country::search($q, 3) as $c) {
                $items[] = ['type' => 'Country', 'title' => $c->name, 'url' => country_url($c), 'image' => upload_url('countries', $c->image)];
            }
            foreach (Place::search($q) as $p) {
                $items[] = ['type' => 'Place', 'title' => $p->name, 'url' => place_url($p), 'image' => upload_url('places', $p->image)];
            }
            foreach ($this->searchPosts($q, 5) as $a) {
                $items[] = ['type' => 'News', 'title' => $a->title, 'url' => post_url($a), 'image' => upload_url('posts', $a->image)];
            }

            return $items;
        });

        return response()->json(['items' => $items]);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        // Loại kết quả (tab trên trang): chỉ nhận 4 giá trị, sai thì mặc định 'places'
        $type = (string) $request->query('type');
        if (!in_array($type, ['places', 'hotels', 'news', 'countries'], true)) {
            $type = 'places';
        }

        // Mỗi loại tìm ở 1 bảng, rồi đổi về cùng 1 dạng {title, text, price, url, image} để view in chung
        $items = [];
        if (mb_strlen($q) >= 2) {
            $items = match ($type) {
                'places' => Place::search($q, 20)->map(fn ($r) => [
                    'title' => $r->name, 'text' => $r->address, 'price' => null,
                    'url' => place_url($r), 'image' => upload_url('places', $r->image),
                ]),
                'hotels' => Hotel::search($q, 20)->map(fn ($r) => [
                    'title' => $r->name, 'text' => $r->address, 'price' => $r->price,
                    'url' => hotel_url($r), 'image' => hotel_image_url($r, 'images/trend_1.png'),
                ]),
                'news' => $this->searchPosts($q, 20)->map(fn ($r) => [
                    'title' => $r->title, 'text' => '', 'price' => null,
                    'url' => post_url($r), 'image' => upload_url('posts', $r->image),
                ]),
                'countries' => Country::search($q, 20)->map(fn ($r) => [
                    'title' => $r->name, 'text' => (string) $r->continent_name, 'price' => null,
                    'url' => country_url($r), 'image' => upload_url('countries', $r->image),
                ]),
            };
            $items = $items->all();
        }

        return view('site.search', [
            'q' => $q,
            'type' => $type,
            'items' => $items,
            'page_css' => HomeController::LISTING_CSS,
            'page_js' => HomeController::LISTING_JS,
        ]);
    }

    // Bài đã đăng có tiêu đề chứa từ khoá
    private function searchPosts(string $q, int $limit)
    {
        return Post::select('id', 'title', 'slug', 'image')
            ->where('is_published', 1)
            ->where('title', 'like', "%{$q}%")
            ->limit($limit)
            ->get();
    }
}
