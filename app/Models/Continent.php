<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Châu lục: cấp trên cùng. continents > countries > places > hotels.
 * Bảng continents: id, name, slug, image, content, sort_order, crawler_href, crawler_credit, created_at, updated_at
 */
class Continent extends Model
{
    protected $guarded = ['id'];

    public function countries(): HasMany
    {
        return $this->hasMany(Country::class);
    }

    /**
     * Danh sách châu lục kèm thống kê, dùng cho trang chủ / admin:
     *   total_countries, total_places, min_price, cover_image + cover_folder (dùng với upload_url()).
     *
     * @param bool      $onlyWithPlaces TRUE: chỉ đếm quốc gia đã có thành phố (trang chủ)
     * @param bool|null $hideEmpty      TRUE: bỏ châu lục chưa có thành phố; NULL = theo $onlyWithPlaces
     */
    public static function withStats(?int $limit = null, bool $onlyWithPlaces = true, int $offset = 0, ?bool $hideEmpty = null): Collection
    {
        $hideEmpty ??= $onlyWithPlaces;

        // Mỗi câu SELECT con chạy riêng cho TỪNG châu lục (continents.id)
        $totalCountries = $onlyWithPlaces
            ? '(SELECT COUNT(DISTINCT c.id) FROM countries c JOIN places p ON p.country_id = c.id WHERE c.continent_id = continents.id)'
            : '(SELECT COUNT(*) FROM countries c WHERE c.continent_id = continents.id)';

        $rows = static::query()
            ->select('continents.*')
            ->selectRaw("$totalCountries AS total_countries")
            ->selectRaw('(SELECT COUNT(*) FROM places p JOIN countries c ON c.id = p.country_id
                WHERE c.continent_id = continents.id) AS total_places')
            // Giá khách sạn rẻ nhất trong châu lục (hotels -> places -> countries)
            ->selectRaw('(SELECT MIN(h.price) FROM hotels h JOIN places p ON p.id = h.place_id
                JOIN countries c ON c.id = p.country_id
                WHERE c.continent_id = continents.id AND h.price > 0) AS min_price')
            // Ảnh dự phòng: ảnh 1 quốc gia (ưu tiên nổi bật), rồi ảnh 1 thành phố
            ->selectRaw("(SELECT c.image FROM countries c
                WHERE c.continent_id = continents.id AND c.image IS NOT NULL AND c.image != ''
                ORDER BY c.is_featured DESC, c.id ASC LIMIT 1) AS country_cover")
            ->selectRaw("(SELECT p.image FROM places p JOIN countries c ON c.id = p.country_id
                WHERE c.continent_id = continents.id AND p.image IS NOT NULL AND p.image != ''
                ORDER BY p.is_featured DESC, p.id ASC LIMIT 1) AS place_cover")
            // HAVING lọc theo cột tính toán -> bỏ châu lục chưa có thành phố
            ->when($hideEmpty, fn ($q) => $q->having('total_places', '>', 0))
            ->orderBy('continents.sort_order')
            ->orderBy('continents.name')
            ->when($limit !== null, fn ($q) => $q->offset($offset)->limit($limit))
            ->get();

        // Ảnh bìa: ảnh riêng -> ảnh quốc gia -> ảnh thành phố
        foreach ($rows as $row) {
            if (!empty($row->image)) {
                [$row->cover_image, $row->cover_folder] = [$row->image, 'continents'];
            } elseif (!empty($row->country_cover)) {
                [$row->cover_image, $row->cover_folder] = [$row->country_cover, 'countries'];
            } else {
                [$row->cover_image, $row->cover_folder] = [$row->place_cover, 'places'];
            }
        }

        return $rows;
    }
}
