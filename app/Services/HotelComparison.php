<?php

namespace App\Services;

use App\Models\Hotel;
use App\Models\Review;
use Illuminate\Support\Collection;

/**
 * So sánh 2..4 khách sạn (trang /compare): gom số liệu từng khách sạn rồi tự sinh ưu / nhược điểm.
 *
 * Ưu / nhược điểm tính theo quy tắc, từ dữ liệu có sẵn trong DB:
 *  - giá, hạng sao, cờ trending (cột hotels.*)
 *  - điểm khách + điểm từng hạng mục (cột guest_insights do crawler lưu)
 *  - tiện nghi chính (cột amenities)
 *  - đánh giá đã duyệt trên site (bảng reviews)
 * Phần lớn quy tắc là SO SÁNH TƯƠNG ĐỐI trong nhóm đang xem (rẻ nhất, nhiều sao nhất...).
 */
class HotelComparison
{
    public const MAX_HOTELS = 4;

    /**
     * Tiện nghi chính hiển thị trong bảng. Tên => regex tìm trong danh sách amenities (không phân biệt hoa/thường).
     * Dùng \b để "spa" không khớp nhầm "space".
     */
    public const KEY_AMENITIES = [
        'Free Wi-Fi' => '/\bfree (wi-?fi|internet)\b/i',
        'Swimming pool' => '/\bpool\b/i',
        'Parking' => '/\bparking\b/i',
        'Airport shuttle' => '/\bairport (shuttle|transfer)/i',
        'Breakfast' => '/\bbreakfast\b/i',
        'Restaurant' => '/\brestaurant\b/i',
        'Fitness center' => '/\b(fitness|gym)\b/i',
        'Spa' => '/\bspa\b/i',
        'Air conditioning' => '/\bair[- ]condition/i',
        '24-hour front desk' => '/\b24[- ]?(hr|hour) front desk\b/i',
        'Room service' => '/\broom service\b/i',
        'Pets allowed' => '/\bpets? (allowed|friendly)\b/i',
    ];

    // Ngưỡng điểm khách (thang 10)
    private const GOOD_SCORE = 8.5;
    private const LOW_SCORE = 7.0;
    // Ngưỡng điểm hạng mục (Location, Cleanliness, Service...; thang 10)
    private const GOOD_CATEGORY = 8.0;
    private const BAD_CATEGORY = 5.0;

    /** Đọc chuỗi "5,7,9" từ URL -> mảng id hợp lệ, không trùng, tối đa MAX_HOTELS, giữ thứ tự. */
    public static function parseIds(?string $raw): array
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $raw)), fn ($id) => $id > 0);

        return array_slice(array_values(array_unique($ids)), 0, self::MAX_HOTELS);
    }

    /**
     * Danh sách khách sạn đã chuẩn hoá để view hiển thị (đúng thứ tự id truyền vào, bỏ id không tồn tại).
     *
     * @return array<int, array> mỗi phần tử: hotel, price, stars, score, label, score_count, categories,
     *                           amenities, amenity_count, review_avg, review_count, summary, pros, cons, best
     */
    public function build(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $hotels = Hotel::query()
            ->select('hotels.*', 'places.name AS place_name', 'places.slug AS place_slug')
            ->leftJoin('places', 'places.id', '=', 'hotels.place_id')
            ->whereIn('hotels.id', $ids)
            ->get()
            ->keyBy('id');

        // Đánh giá đã duyệt trên site: 1 truy vấn cho cả nhóm
        $reviews = Review::query()
            ->selectRaw('hotel_id, COUNT(*) AS total, AVG(rating) AS avg_rating')
            ->whereIn('hotel_id', $ids)
            ->where('is_approved', 1)
            ->groupBy('hotel_id')
            ->get()
            ->keyBy('hotel_id');

        $rows = [];
        foreach ($ids as $id) {
            if ($hotel = $hotels->get($id)) {
                $rows[] = $this->normalize($hotel, $reviews->get($id));
            }
        }

        return $this->judge($rows);
    }

    /** Tên các hạng mục điểm (Location, Cleanliness...) xuất hiện ở ít nhất 1 khách sạn: làm các dòng của bảng. */
    public static function categoryLabels(array $rows): array
    {
        $labels = [];
        foreach ($rows as $row) {
            foreach (array_keys($row['categories']) as $label) {
                $labels[$label] = true;
            }
        }

        return array_keys($labels);
    }

    /** Gom số liệu của 1 khách sạn; dữ liệu JSON hỏng / thiếu thì coi như rỗng. */
    private function normalize(Hotel $hotel, ?object $review): array
    {
        $insights = json_decode((string) $hotel->guest_insights, true);
        $insights = is_array($insights) ? $insights : [];

        $categories = [];
        foreach ((array) ($insights['categories'] ?? []) as $c) {
            if (is_array($c) && trim((string) ($c['label'] ?? '')) !== '' && isset($c['score'])) {
                $categories[trim((string) $c['label'])] = (float) $c['score'];
            }
        }

        $amenityList = json_decode((string) $hotel->amenities, true);
        $amenityList = is_array($amenityList)
            ? array_values(array_filter(array_map(fn ($a) => trim((string) (is_array($a) ? ($a['name'] ?? '') : $a)), $amenityList)))
            : [];
        // Bỏ dòng phủ định ("No pets allowed") để không đếm nhầm là có tiện nghi
        $positive = array_filter($amenityList, fn ($a) => !preg_match('/^no\b/i', $a));

        $amenities = [];
        foreach (self::KEY_AMENITIES as $name => $pattern) {
            $amenities[$name] = (bool) preg_grep($pattern, $positive);
        }

        $score = isset($insights['score']) && is_numeric($insights['score']) ? (float) $insights['score'] : null;

        return [
            'hotel' => $hotel,
            'price' => (int) $hotel->price,
            'stars' => max(0, min(5, (int) $hotel->rating)),
            'score' => $score,
            'label' => (string) ($insights['label'] ?? ''),
            'score_count' => (int) ($insights['count'] ?? 0),
            'categories' => $categories,
            'amenities' => $amenities,
            'amenity_count' => count($positive),
            'review_avg' => $review ? round((float) $review->avg_rating, 1) : null,
            'review_count' => $review ? (int) $review->total : 0,
            'summary' => decode_unicode_escapes(trim((string) ($insights['summary'] ?? ''))),
            'pros' => [],
            'cons' => [],
            'best' => [], // các ô đáng tô nổi trong bảng: price, stars, score, amenity_count, category:<tên>
        ];
    }

    /** Sinh ưu / nhược điểm và đánh dấu ô tốt nhất, so sánh giữa các khách sạn trong nhóm. */
    private function judge(array $rows): array
    {
        $group = count($rows) > 1;

        $prices = array_filter(array_column($rows, 'price'));          // bỏ giá 0 (= "liên hệ")
        $minPrice = $prices ? min($prices) : 0;
        $maxPrice = $prices ? max($prices) : 0;
        $stars = array_filter(array_column($rows, 'stars'));
        $maxStars = $stars ? max($stars) : 0;
        $scores = array_filter(array_column($rows, 'score'), fn ($s) => $s !== null);
        $maxScore = $scores ? max($scores) : null;
        $maxAmenities = max(array_column($rows, 'amenity_count') ?: [0]);

        // Khách sạn nào có tiện nghi gì: dùng để tìm "có mà nơi khác không có"
        $amenityOwners = [];
        foreach (array_keys(self::KEY_AMENITIES) as $name) {
            $amenityOwners[$name] = count(array_filter($rows, fn ($r) => $r['amenities'][$name]));
        }

        foreach ($rows as &$r) {
            $pros = [];
            $cons = [];

            // ---- Giá ----
            if ($r['price'] <= 0) {
                $cons[] = 'No published price: you need to contact us for a quote';
            } elseif ($group && count($prices) > 1 && $minPrice < $maxPrice) {
                if ($r['price'] === $minPrice) {
                    $pros[] = 'Cheapest option: $' . number_format($minPrice) . '/night (saves $' . number_format($maxPrice - $minPrice) . ' vs the priciest)';
                    $r['best'][] = 'price';
                } elseif ($r['price'] === $maxPrice) {
                    $cons[] = 'Most expensive here: $' . number_format($maxPrice - $minPrice) . '/night more than the cheapest';
                }
            }

            // ---- Hạng sao ----
            if ($r['stars'] === 0) {
                $cons[] = 'No official star rating';
            } else {
                if ($group && $r['stars'] === $maxStars && min($stars ?: [0]) < $maxStars) {
                    $pros[] = "Highest star rating in this comparison ({$r['stars']}★)";
                    $r['best'][] = 'stars';
                } elseif ($r['stars'] >= 5) {
                    $pros[] = '5-star property';
                }
                if ($r['stars'] <= 2) {
                    $cons[] = "Only {$r['stars']}★: expect basic facilities";
                }
            }

            // ---- Điểm khách (guest_insights) ----
            if ($r['score'] === null) {
                $cons[] = 'No verified guest ratings yet';
            } else {
                $text = number_format($r['score'], 1) . '/10' . ($r['label'] !== '' ? ' (' . $r['label'] . ')' : '');
                if ($group && count($scores) > 1 && $r['score'] === $maxScore && min($scores) < $maxScore) {
                    $pros[] = 'Best guest score here: ' . $text;
                    $r['best'][] = 'score';
                } elseif ($r['score'] >= self::GOOD_SCORE) {
                    $pros[] = 'Guests rate it highly: ' . $text;
                }
                if ($r['score'] < self::LOW_SCORE) {
                    $cons[] = 'Below-average guest score: ' . $text;
                }
                if ($r['score_count'] > 0 && $r['score_count'] < 50) {
                    $cons[] = 'Few verified ratings (' . $r['score_count'] . '), the score may not be reliable';
                }
            }

            // ---- Điểm từng hạng mục ----
            foreach ($r['categories'] as $label => $score) {
                if ($score >= self::GOOD_CATEGORY) {
                    $pros[] = "Guests praise the {$label} (" . self::fmt($score) . '/10)';
                } elseif ($score <= self::BAD_CATEGORY) {
                    $cons[] = "Weak reviews for {$label} (" . self::fmt($score) . '/10)';
                }
            }

            // ---- Tiện nghi chính: so với các khách sạn khác trong nhóm ----
            if ($group) {
                $extras = [];
                $missing = [];
                foreach ($r['amenities'] as $name => $has) {
                    if ($has && $amenityOwners[$name] < count($rows)) {
                        $extras[] = $name;           // mình có, ít nhất 1 nơi khác không có
                    } elseif (!$has && $amenityOwners[$name] > 0) {
                        $missing[] = $name;          // nơi khác có, mình không có
                    }
                }
                if ($extras) {
                    $pros[] = 'Has what some others lack: ' . implode(', ', $extras);
                }
                if ($missing) {
                    $cons[] = 'Missing compared to others: ' . implode(', ', $missing);
                }
                if ($r['amenity_count'] > 0 && $r['amenity_count'] === $maxAmenities
                    && min(array_column($rows, 'amenity_count')) < $maxAmenities) {
                    $pros[] = "Most amenities listed ({$r['amenity_count']})";
                    $r['best'][] = 'amenity_count';
                }
            } elseif (!$r['amenities']['Free Wi-Fi']) {
                $cons[] = 'Free Wi-Fi not listed';
            }
            if ($r['amenity_count'] === 0) {
                $cons[] = 'No amenity information available';
            }

            // ---- Khác ----
            if (!empty($r['hotel']->is_trending)) {
                $pros[] = 'Trending: popular with travelers right now';
            }
            if ($r['review_count'] > 0 && $r['review_avg'] >= 4) {
                $pros[] = "Rated {$r['review_avg']}/5 by {$r['review_count']} TravelVN guest" . ($r['review_count'] > 1 ? 's' : '');
            } elseif ($r['review_count'] > 0 && $r['review_avg'] < 3) {
                $cons[] = "Low rating from TravelVN guests ({$r['review_avg']}/5)";
            }

            $r['pros'] = $pros;
            $r['cons'] = $cons;
        }
        unset($r);

        // Ô tốt nhất cho từng hạng mục điểm (chỉ khi các khách sạn có điểm khác nhau)
        if ($group) {
            foreach (self::categoryLabels($rows) as $label) {
                $values = array_filter(array_map(fn ($r) => $r['categories'][$label] ?? null, $rows), fn ($v) => $v !== null);
                if (count($values) > 1 && max($values) > min($values)) {
                    foreach ($rows as &$r) {
                        if (($r['categories'][$label] ?? null) === max($values)) {
                            $r['best'][] = 'category:' . $label;
                        }
                    }
                    unset($r);
                }
            }
        }

        return $rows;
    }

    // 10.0 -> "10", 8.5 -> "8.5"
    private static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1), '0'), '.');
    }
}
