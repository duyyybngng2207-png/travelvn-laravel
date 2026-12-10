<?php

namespace App\Services\Chat;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Các "công cụ" AI được phép gọi để lấy dữ liệu thật từ database.
 * AI không tự biết khách sạn nào có trên web: nó gọi công cụ, server truy vấn MySQL rồi trả kết quả gọn cho AI.
 *   - search_hotels: lọc khách sạn theo quốc gia, thành phố, giá, số sao, từ khoá tiện nghi
 *   - list_destinations: các thành phố kèm số khách sạn và khoảng giá (khi khách chưa chọn nơi đến)
 */
class HotelTools
{
    private const MAX_RESULTS = 15;
    private const MAX_AMENITIES = 5;

    /** Khai báo công cụ gửi cho AI (định dạng trung gian, xem LlmClient). */
    public function definitions(): array
    {
        return [
            [
                'name' => 'search_hotels',
                'description' => 'Search hotels on the TravelVN website. Use country and city names in English as on the website. Prices are in USD per night. All filters are optional.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'country' => ['type' => 'string', 'description' => 'Country name, e.g. Vietnam'],
                        'city' => ['type' => 'string', 'description' => 'City name, e.g. Da Nang'],
                        'keywords' => ['type' => 'string', 'description' => 'Words that must appear in amenities or description, e.g. "pool beach"'],
                        'min_price' => ['type' => 'integer', 'description' => 'Minimum price per night in USD'],
                        'max_price' => ['type' => 'integer', 'description' => 'Maximum price per night in USD'],
                        'min_stars' => ['type' => 'integer', 'description' => 'Minimum star rating (1-5)'],
                    ],
                ],
            ],
            [
                'name' => 'list_destinations',
                'description' => 'List cities on the TravelVN website with their country, number of hotels and price range (USD per night). Use when the guest has not chosen a destination.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'max_price' => ['type' => 'integer', 'description' => 'Guest budget per night in USD, to count hotels within budget'],
                    ],
                ],
            ],
        ];
    }

    /** Chạy công cụ theo tên AI yêu cầu. */
    public function run(string $name, array $args): array
    {
        return match ($name) {
            'search_hotels' => $this->searchHotels($args),
            'list_destinations' => $this->listDestinations($this->positiveInt($args['max_price'] ?? null)),
            default => ['error' => 'Unknown tool'],
        };
    }

    public function searchHotels(array $args): array
    {
        $query = $this->baseQuery()->select(
            'hotels.id', 'hotels.name', 'hotels.price', 'hotels.rating', 'hotels.rating_count', 'hotels.amenities',
            'places.name AS city', 'countries.name AS country',
        );

        $this->whereLike($query, 'countries.name', $args['country'] ?? null);
        $this->whereLike($query, 'places.name', $args['city'] ?? null);

        // Mỗi từ khoá phải xuất hiện trong tiện nghi HOẶC mô tả
        foreach (preg_split('/[\s,]+/u', trim((string) ($args['keywords'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%' . mb_strtolower($word) . '%';
            $query->where(function (Builder $q) use ($like) {
                $q->whereRaw('LOWER(hotels.amenities) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(hotels.description) LIKE ?', [$like]);
            });
        }

        if ($min = $this->positiveInt($args['min_price'] ?? null)) {
            $query->where('hotels.price', '>=', $min);
        }
        if ($max = $this->positiveInt($args['max_price'] ?? null)) {
            $query->where('hotels.price', '<=', $max);
        }
        if ($stars = $this->positiveInt($args['min_stars'] ?? null)) {
            $query->where('hotels.rating', '>=', $stars);
        }

        $hotels = $query->orderByDesc('hotels.rating')
            ->orderByDesc('hotels.rating_count')
            ->orderBy('hotels.price')
            ->limit(self::MAX_RESULTS)
            ->get()
            ->map(fn ($h) => [
                'id' => (int) $h->id,
                'name' => $h->name,
                'city' => (string) $h->city,
                'country' => (string) $h->country,
                'price' => (int) $h->price,
                'stars' => $h->rating !== null ? (int) $h->rating : null,
                'reviews' => $h->rating_count !== null ? (int) $h->rating_count : null,
                'amenities' => $this->amenities($h->amenities),
            ])
            ->all();

        return ['hotels' => $hotels];
    }

    public function listDestinations(?int $maxPrice): array
    {
        $columns = [
            'places.name AS city', 'countries.name AS country',
            DB::raw('COUNT(*) AS hotels'), DB::raw('MIN(hotels.price) AS min_price'), DB::raw('AVG(hotels.price) AS avg_price'),
        ];
        if ($maxPrice) {
            $columns[] = DB::raw('SUM(CASE WHEN hotels.price <= ' . (int) $maxPrice . ' THEN 1 ELSE 0 END) AS within_budget');
        }

        $rows = $this->baseQuery()
            ->select($columns)
            ->groupBy('places.id', 'places.name', 'countries.name')
            ->orderBy('countries.name')
            ->orderBy('places.name')
            ->toBase()
            ->get();

        return ['destinations' => $rows->map(function ($r) use ($maxPrice) {
            $row = [
                'city' => (string) $r->city,
                'country' => (string) $r->country,
                'hotels' => (int) $r->hotels,
                'min_price' => (int) $r->min_price,
                'avg_price' => (int) round((float) $r->avg_price),
            ];
            if ($maxPrice) {
                $row['within_budget'] = (int) $r->within_budget;
            }

            return $row;
        })->all()];
    }

    /** Khách sạn có giá, nối thành phố và quốc gia. */
    private function baseQuery(): Builder
    {
        return Hotel::query()
            ->join('places', 'places.id', '=', 'hotels.place_id')
            ->leftJoin('countries', 'countries.id', '=', 'places.country_id')
            ->where('hotels.price', '>', 0);
    }

    /** So tên không phân biệt hoa thường (chạy được cả MySQL lẫn SQLite khi test). */
    private function whereLike(Builder $query, string $column, mixed $value): void
    {
        $value = trim((string) $value);
        if ($value !== '') {
            $query->whereRaw("LOWER($column) LIKE ?", ['%' . mb_strtolower($value) . '%']);
        }
    }

    private function positiveInt(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /** Cột amenities là chuỗi JSON dạng ["Free Wi-Fi", ...]: lấy vài mục đầu, dữ liệu hỏng -> []. */
    private function amenities(?string $json): array
    {
        $list = json_decode((string) $json, true);
        if (!is_array($list)) {
            return [];
        }

        return array_values(array_slice(array_filter($list, 'is_string'), 0, self::MAX_AMENITIES));
    }
}
