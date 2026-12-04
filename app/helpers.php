<?php

// ======================================================================
// CÁC HÀM DÙNG CHUNG (chuyển từ application/helpers/ của bản CodeIgniter).
// File được nạp tự động qua composer.json -> "autoload" -> "files",
// nên gọi được ở mọi controller, model và view Blade.
// ======================================================================

use Illuminate\Support\Facades\DB;

// ---------------------------------------------------------------------
// ẢNH (image_helper.php cũ)
// Quy ước: DB chỉ lưu TÊN FILE ảnh, file nằm ở public/uploads/<bảng>/
// ---------------------------------------------------------------------

if (!function_exists('upload_url')) {
    /**
     * URL ảnh đã upload, ví dụ upload_url('places', $place->image, 'images/offer_1.jpg').
     * Cột ảnh trống hoặc file không còn trên ổ đĩa -> trả ảnh mặc định ($fallback), không có thì ''.
     */
    function upload_url(string $folder, ?string $file, ?string $fallback = null): string
    {
        // basename(): chỉ giữ tên file, bỏ mọi "../" -> không đọc được file ngoài thư mục uploads
        $file = basename(trim((string) $file));

        if ($file !== '' && is_file(public_path("uploads/{$folder}/{$file}"))) {
            // rawurlencode: tên file có dấu ngoặc, khoảng trắng, tiếng Việt... vẫn chạy được trong URL
            return asset("uploads/{$folder}/" . rawurlencode($file));
        }

        return $fallback !== null ? asset($fallback) : '';
    }
}

if (!function_exists('local_media_url')) {
    /**
     * Ảnh crawler được lưu dạng URL đầy đủ của bản CI (http://travelvn.test/assets/media/...).
     * File đó đã có trong public/assets/media/ -> trả URL theo tên miền đang chạy,
     * để web vẫn hiện ảnh khi chạy ở tên miền khác. URL ngoài (không có file trong máy) giữ nguyên.
     */
    function local_media_url(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (str_starts_with($path, '/assets/media/') && is_file(public_path(rawurldecode($path)))) {
            return asset(ltrim($path, '/'));
        }

        return $url;
    }
}

if (!function_exists('hotel_image_url')) {
    /**
     * Ảnh khách sạn: ảnh admin tải lên (image) -> ảnh crawler dạng URL (thumbnail) -> ảnh mặc định.
     */
    function hotel_image_url(object $hotel, string $fallback = 'images/trend_1.png'): string
    {
        $url = upload_url('hotels', $hotel->image ?? null);
        if ($url !== '') {
            return $url;
        }

        // Ảnh crawler lưu dạng URL đầy đủ, chỉ nhận http/https
        $thumb = trim((string) ($hotel->thumbnail ?? ''));
        if ($thumb !== '' && preg_match('#^https?://#i', $thumb)) {
            return local_media_url($thumb);
        }

        return asset($fallback);
    }
}

if (!function_exists('css_bg')) {
    /**
     * Thuộc tính style background-image, đã escape -> in bằng {!! css_bg($url) !!}.
     */
    function css_bg(?string $url): string
    {
        // Đổi ' thành %27 để URL không làm vỡ chuỗi url('...'); e() chống chèn mã HTML
        return "background-image:url('" . e(str_replace("'", '%27', (string) $url)) . "')";
    }
}

// ---------------------------------------------------------------------
// SLUG + URL TRANG CÔNG KHAI (slug_helper.php cũ)
// Slug = phần chữ không dấu trên URL, vd "Phú Quốc" -> "phu-quoc" -> /place/phu-quoc
// ---------------------------------------------------------------------

if (!function_exists('slugify')) {
    // "Đà Nẵng 2026!" -> "da-nang-2026"
    function slugify(?string $text): string
    {
        $text = mb_strtolower(trim((string) $text), 'UTF-8');

        // Bỏ dấu tiếng Việt: mỗi nhóm ký tự có dấu -> 1 chữ không dấu
        $map = [
            'a' => 'àáạảãâầấậẩẫăằắặẳẵ',
            'e' => 'èéẹẻẽêềếệểễ',
            'i' => 'ìíịỉĩ',
            'o' => 'òóọỏõôồốộổỗơờớợởỡ',
            'u' => 'ùúụủũưừứựửữ',
            'y' => 'ỳýỵỷỹ',
            'd' => 'đ',
        ];
        foreach ($map as $to => $chars) {
            $text = preg_replace('/[' . $chars . ']/u', $to, $text);
        }

        // Ký tự không phải a-z, 0-9 -> "-", rồi bỏ "-" thừa ở 2 đầu
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);

        return trim($text, '-');
    }
}

if (!function_exists('unique_slug')) {
    // Slug không trùng trong bảng $table: đã có "phu-quoc" thì trả "phu-quoc-2", "phu-quoc-3"...
    //   $ignoreId: khi SỬA bản ghi, bỏ qua chính nó
    function unique_slug(string $table, ?string $text, int $ignoreId = 0): string
    {
        $base = slugify($text) ?: 'item';
        $slug = $base;
        $i = 2;

        while (DB::table($table)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}

if (!function_exists('slug_key')) {
    // Phần cuối URL của 1 bản ghi: slug nếu có, không thì id (bản ghi cũ chưa có slug)
    function slug_key(object $row): string
    {
        return !empty($row->slug) ? (string) $row->slug : (string) (int) ($row->id ?? 0);
    }
}

// ---- Các hàm tạo link, dùng trong view: href="{{ place_url($place) }}" ----
// Mỗi hàm tương ứng 1 route trong routes/web.php

if (!function_exists('place_url')) {
    function place_url(object $place): string
    {
        return url('place/' . slug_key($place));
    }
}

if (!function_exists('book_url')) {
    function book_url(object $place): string
    {
        return url('book/' . slug_key($place));
    }
}

if (!function_exists('continent_url')) {
    function continent_url(object $continent): string
    {
        return url('continent/' . slug_key($continent));
    }
}

if (!function_exists('country_url')) {
    function country_url(object $country): string
    {
        return url('country/' . slug_key($country));
    }
}

if (!function_exists('category_url')) {
    // Link danh mục cũ (route này chỉ 301 về trang chủ)
    function category_url(object $category): string
    {
        return url('category/' . slug_key($category));
    }
}

if (!function_exists('post_url')) {
    function post_url(object $post): string
    {
        return url('news/' . slug_key($post));
    }
}

if (!function_exists('hotel_path')) {
    // "hotel/12-ten-khach-san": id quyết định bản ghi, phần slug để đẹp/SEO
    function hotel_path(object $hotel): string
    {
        $slug = !empty($hotel->slug) ? $hotel->slug : slugify($hotel->name ?? '');

        return 'hotel/' . (int) $hotel->id . ($slug !== '' ? '-' . $slug : '');
    }
}

if (!function_exists('hotel_url')) {
    function hotel_url(object $hotel): string
    {
        return url(hotel_path($hotel));
    }
}

if (!function_exists('review_url')) {
    // Form viết đánh giá: review/<id>-<slug> (cùng phần đuôi với hotel_url)
    function review_url(object $hotel): string
    {
        return url('review/' . substr(hotel_path($hotel), strlen('hotel/')));
    }
}

if (!function_exists('hotel_book_url')) {
    // Form đặt của địa điểm, chọn sẵn khách sạn (?hotel=<id>)
    function hotel_book_url(object $place, object $hotel): string
    {
        return book_url($place) . '?hotel=' . (int) $hotel->id;
    }
}

if (!function_exists('decode_unicode_escapes')) {
    /**
     * Đổi mã unicode dạng chữ ("à") thành ký tự thật ("à").
     * Dữ liệu crawl từ JSON-LD đôi khi bị escape 2 lần nên còn sót các mã này.
     */
    function decode_unicode_escapes(?string $text): ?string
    {
        if ($text === null || !str_contains($text, '\u')) {
            return $text;
        }

        return preg_replace_callback('/\\\\u([0-9a-fA-F]{4})/', function ($m) {
            return mb_convert_encoding(pack('n', hexdec($m[1])), 'UTF-8', 'UTF-16BE');
        }, $text);
    }
}

// ---------------------------------------------------------------------
// TRANG QUẢN TRỊ (admin_helper.php cũ)
// ---------------------------------------------------------------------

if (!function_exists('admin_source_badge')) {
    /**
     * Nhãn nguồn dữ liệu trong bảng admin: tên miền crawler (bấm mở trang gốc) hoặc "Thủ công".
     * Trả HTML đã escape -> in bằng {!! admin_source_badge(...) !!}.
     */
    function admin_source_badge(?string $crawlerHref): string
    {
        if (empty($crawlerHref)) {
            return '<span class="badge bg-secondary">Thủ công</span>';
        }

        $host = parse_url($crawlerHref, PHP_URL_HOST) ?: 'Crawler';

        return '<a href="' . e($crawlerHref) . '" target="_blank" rel="noopener noreferrer" '
            . 'class="badge bg-info text-decoration-none" title="' . e($crawlerHref) . '">'
            . e(preg_replace('/^(www|en|vi)\./', '', $host)) . '</a>';
    }
}
