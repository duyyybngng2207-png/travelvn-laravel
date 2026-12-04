<?php

namespace App\Http\Controllers;

use App\Models\Continent;
use App\Models\Country;
use App\Models\Hotel;
use App\Models\Place;
use App\Models\Review;
use Illuminate\Http\Request;

// ======================================================================
// CÁC TRANG DUYỆT CÔNG KHAI (route trong routes/web.php):
//   /                  -> index()      trang chủ
//   /continent/<slug>  -> continent()  danh sách quốc gia của châu lục
//   /country/<slug>    -> country()    danh sách thành phố của quốc gia (+ lọc AJAX)
//   /place/<slug>      -> place()      chi tiết thành phố
//   /hotel/<id>-<slug> -> hotel()      chi tiết khách sạn
// ======================================================================
class HomeController extends Controller
{
    // CSS / JS của template cho các trang chi tiết (thành phố, khách sạn, đặt lịch, đánh giá, tìm kiếm)
    public const LISTING_CSS = ['plugins/colorbox/colorbox.css', 'styles/single_listing_styles.css', 'styles/single_listing_responsive.css'];
    public const LISTING_JS = ['plugins/parallax-js-master/parallax.min.js', 'plugins/colorbox/jquery.colorbox-min.js', 'js/single_listing_custom.js'];

    // ---------------- TRANG CHỦ ----------------
    public function index()
    {
        return view('site.home', [
            // "the best offers": mỗi châu lục 1 thành phố, tối đa 6
            'places_list' => Place::homePlaces(6),
            // "Explore by continent": hiện cả châu lục chưa có thành phố ("coming soon")
            'continents_list' => Continent::withStats(null, true, 0, false),
            'trending_list' => Hotel::trending(8),
            'featured_list' => Place::where('is_featured', 1)->orderByDesc('id')->limit(5)->get(),
            // 5 đánh giá đã duyệt mới nhất
            'testimonials' => Review::where('is_approved', 1)->latest()->limit(5)->get(),
            'page_js' => ['js/custom.js'],
        ]);
    }

    // ---------------- CHÂU LỤC: /continent/<slug> ----------------
    public function continent(Request $request, string $slug)
    {
        $continent = ctype_digit($slug)
            ? Continent::find((int) $slug)
            : Continent::where('slug', $slug)->first();
        abort_unless($continent, 404);

        if ($redirect = self::canonical($request, $slug, $continent->slug, 'continent')) {
            return $redirect;
        }

        return view('site.continent', [
            'continent' => $continent,
            // Chỉ quốc gia đã có thành phố, kèm số thành phố + giá từ
            'countries_list' => Country::withStats(null, true, 0, $continent->id),
            'page_css' => ['styles/offers_styles.css', 'styles/offers_responsive.css'],
            'page_js' => ['plugins/parallax-js-master/parallax.min.js', 'js/offers_custom.js'],
        ]);
    }

    // ---------------- QUỐC GIA: /country/<slug> ----------------
    // Cùng 1 URL phục vụ 2 kiểu: mở trang (HTML đầy đủ) và lọc AJAX (JSON {total, html})
    public function country(Request $request, string $slug)
    {
        $country = Country::findByKey($slug);
        abort_unless($country, 404);

        if ($redirect = self::canonical($request, $slug, $country->slug, 'country')) {
            return $redirect;
        }

        // Bộ lọc ?name=asc|desc&stars=1..5: giá trị lạ bị bỏ (không đưa thẳng vào SQL)
        $name = strtolower((string) $request->query('name'));
        $stars = (int) $request->query('stars');
        $filters = [
            'name' => in_array($name, ['asc', 'desc'], true) ? $name : '',
            'stars' => ($stars >= 1 && $stars <= 5) ? $stars : 0,
        ];
        $places = Place::byCountry($country->id, $filters);

        if ($request->ajax()) {
            if ($deny = $this->throttle('category_filter', 20, 10)) {
                return $deny;
            }

            return response()->json([
                'total' => $places->count(),
                'html' => view('site.partials.category_items', ['places_list' => $places])->render(),
            ])->withHeaders(['Vary' => 'X-Requested-With', 'Cache-Control' => 'no-store']);
        }

        return view('site.country', [
            'country' => $country,
            'places_list' => $places,
            'filters' => $filters,
            // Phân biệt "quốc gia chưa có thành phố" với "lọc không ra kết quả"
            'has_places' => Place::where('country_id', $country->id)->exists(),
            'page_css' => ['styles/offers_styles.css', 'styles/offers_responsive.css'],
            'page_js' => ['plugins/parallax-js-master/parallax.min.js', 'js/offers_custom.js', 'js/category_filter.js'],
        ]);
    }

    // ---------------- CHI TIẾT THÀNH PHỐ: /place/<slug> ----------------
    public function place(Request $request, string $slug)
    {
        $place = Place::findByKey($slug);
        abort_unless($place, 404);

        if ($redirect = self::canonical($request, $slug, $place->slug, 'place')) {
            return $redirect;
        }

        // Đánh giá viết theo khách sạn -> trang thành phố gộp đánh giá của các khách sạn thuộc nó
        $reviews = Review::query()
            ->join('hotels', 'hotels.id', '=', 'reviews.hotel_id')
            ->where('hotels.place_id', $place->id)
            ->where('reviews.is_approved', 1);

        return view('site.detail', [
            'place' => $place,
            'hotels' => Hotel::byPlace($place->id, 6),
            'reviews' => (clone $reviews)
                ->select('reviews.id', 'reviews.name', 'reviews.content', 'reviews.rating', 'reviews.created_at',
                    'hotels.id AS hotel_id', 'hotels.name AS hotel_name', 'hotels.slug AS hotel_slug')
                ->orderByDesc('reviews.id')
                ->get(),
            'review_stats' => $reviews->selectRaw('COUNT(*) AS total, AVG(reviews.rating) AS avg_rating')->first(),
            'page_css' => self::LISTING_CSS,
            'page_js' => self::LISTING_JS,
        ]);
    }

    // ---------------- CHI TIẾT KHÁCH SẠN: /hotel/<id>-<slug> ----------------
    public function hotel(Request $request, int $id, string $slug = '')
    {
        $hotel = Hotel::detail($id);
        abort_unless($hotel, 404);

        // Thiếu hoặc sai phần tên (ví dụ đã đổi tên khách sạn) thì 301 về URL chuẩn
        $current = 'hotel/' . $id . ($slug !== '' ? '-' . $slug : '');
        if ($current !== hotel_path($hotel) && $request->isMethod('get')) {
            return redirect(hotel_url($hotel), 301);
        }

        // Thành phố / quốc gia / châu lục dạng object để dùng với place_url(), country_url()...
        $place = $hotel->place_id
            ? (object) ['id' => $hotel->place_id, 'slug' => $hotel->place_slug, 'name' => $hotel->place_name, 'address' => $hotel->place_address]
            : null;
        $country = $hotel->country_slug ? (object) ['slug' => $hotel->country_slug, 'name' => $hotel->country_name] : null;
        $continent = $hotel->continent_slug ? (object) ['slug' => $hotel->continent_slug, 'name' => $hotel->continent_name] : null;

        // Sửa mã unicode dạng chữ còn sót trong dữ liệu crawl
        $hotel->description = decode_unicode_escapes($hotel->description);

        // FAQ: chỉ giữ mục có câu hỏi
        $faqs = [];
        foreach ($this->jsonList($hotel->faqs) as $faq) {
            if (is_array($faq) && trim((string) ($faq['question'] ?? '')) !== '') {
                $faqs[] = [
                    'question' => trim(decode_unicode_escapes((string) $faq['question'])),
                    'answer' => trim(decode_unicode_escapes((string) ($faq['answer'] ?? ''))),
                ];
            }
        }

        $insights = json_decode((string) $hotel->guest_insights, true);
        $approved = Review::where('hotel_id', $hotel->id)->where('is_approved', 1);

        return view('site.hotel_detail', [
            'hotel' => $hotel,
            'place' => $place,
            'country' => $country,
            'continent' => $continent,
            // "Khách sạn khác cùng thành phố": 4 khách sạn, bỏ chính khách sạn đang xem
            'other_hotels' => $place ? Hotel::byPlace($place->id, 4, $hotel->id) : collect(),
            // Chỉ lấy cột cần hiển thị, không lấy email của khách
            'reviews' => (clone $approved)->select('id', 'name', 'content', 'rating', 'created_at')->orderByDesc('id')->get(),
            'review_stats' => $approved->selectRaw('COUNT(*) AS total, AVG(rating) AS avg_rating')->first(),
            'albums' => $this->hotelAlbums($hotel),
            'amenities' => $this->jsonList($hotel->amenities),
            'insights' => is_array($insights) ? $insights : [],
            'faqs' => $faqs,
            'page_css' => self::LISTING_CSS,
            'page_js' => self::LISTING_JS,
        ]);
    }

    /**
     * Link cũ dạng số (place/2) hoặc sai hoa/thường -> 301 sang slug chuẩn. Chỉ với GET
     * (redirect POST sẽ mất dữ liệu form). Giữ nguyên query string (ví dụ book/1?hotel=3).
     */
    public static function canonical(Request $request, string $key, ?string $slug, string $prefix)
    {
        if (!empty($slug) && $key !== $slug && $request->isMethod('get')) {
            $qs = $request->getQueryString();

            return redirect(url($prefix . '/' . $slug) . ($qs ? '?' . $qs : ''), 301);
        }

        return null;
    }

    /** Giải mã cột JSON dạng danh sách; rỗng/hỏng trả về mảng rỗng. */
    private function jsonList(?string $json): array
    {
        $list = json_decode((string) $json, true);

        return is_array($list) ? array_values($list) : [];
    }

    /** Album ảnh: chỉ giữ URL http(s) hợp lệ, bỏ trùng, tối đa 12 ảnh. */
    private function hotelAlbums(Hotel $hotel): array
    {
        $urls = [];
        foreach ($this->jsonList($hotel->albums) as $item) {
            // Crawler lưu {url, caption}, admin nhập tay lưu chuỗi URL -> lấy URL cho cả 2 kiểu
            $url = trim((string) (is_array($item) ? ($item['url'] ?? $item['contentUrl'] ?? '') : $item));
            if ($url !== '' && preg_match('#^https?://#i', $url)) {
                $url = local_media_url($url);
                if (!in_array($url, $urls, true)) {
                    $urls[] = $url;
                }
            }
        }

        return array_slice($urls, 0, 12);
    }
}
