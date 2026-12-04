<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Quốc gia: thuộc 1 châu lục (continent_id), có nhiều thành phố (places.country_id).
 * Bảng countries: id, name, slug, continent_id, code, image, content, is_featured, crawler_href, crawler_credit, ...
 */
class Country extends Model
{
    protected $guarded = ['id'];

    public function continent(): BelongsTo
    {
        return $this->belongsTo(Continent::class);
    }

    public function places(): HasMany
    {
        return $this->hasMany(Place::class);
    }

    /** SELECT countries.* + tên/slug châu lục (continent_name, continent_slug) cho breadcrumb / admin. */
    public static function withContinent(): Builder
    {
        return static::query()
            ->select('countries.*', 'continents.name AS continent_name', 'continents.slug AS continent_slug')
            ->leftJoin('continents', 'continents.id', '=', 'countries.continent_id');
    }

    /** Tìm theo id (chuỗi toàn số) hoặc slug - link cũ dạng country/5 vẫn chạy. */
    public static function findByKey(string $key): ?self
    {
        return ctype_digit($key)
            ? static::withContinent()->where('countries.id', (int) $key)->first()
            : static::withContinent()->where('countries.slug', $key)->first();
    }

    /**
     * Danh sách quốc gia kèm total_places, min_price, cover_image/cover_folder, continent_name.
     * Nổi bật trước -> nhiều thành phố hơn -> tên A-Z.
     *
     * @param int|null $continentId chỉ lấy quốc gia của châu lục này (trang continent/<slug>)
     */
    public static function withStats(?int $limit = null, bool $onlyWithPlaces = true, int $offset = 0, ?int $continentId = null): Collection
    {
        $rows = static::query()
            ->select('countries.*', 'continents.name AS continent_name')
            ->selectRaw('COUNT(places.id) AS total_places')
            ->selectRaw('(SELECT MIN(h.price) FROM hotels h JOIN places hp ON hp.id = h.place_id
                WHERE hp.country_id = countries.id AND h.price > 0) AS min_price')
            ->selectRaw("(SELECT p.image FROM places p
                WHERE p.country_id = countries.id AND p.image IS NOT NULL AND p.image != ''
                ORDER BY p.is_featured DESC, p.id ASC LIMIT 1) AS place_cover")
            ->leftJoin('continents', 'continents.id', '=', 'countries.continent_id')
            ->leftJoin('places', 'places.country_id', '=', 'countries.id')
            ->when($continentId !== null, fn ($q) => $q->where('countries.continent_id', $continentId))
            ->groupBy('countries.id')
            ->when($onlyWithPlaces, fn ($q) => $q->having('total_places', '>', 0))
            ->orderByDesc('countries.is_featured')
            ->orderByDesc('total_places')
            ->orderBy('countries.name')
            ->when($limit !== null, fn ($q) => $q->offset($offset)->limit($limit))
            ->get();

        foreach ($rows as $row) {
            if (!empty($row->image)) {
                [$row->cover_image, $row->cover_folder] = [$row->image, 'countries'];
            } else {
                [$row->cover_image, $row->cover_folder] = [$row->place_cover, 'places'];
            }
        }

        return $rows;
    }

    // Tìm theo tên quốc gia HOẶC tên châu lục (gõ "asia" ra các nước châu Á)
    public static function search(string $keyword, int $limit = 20): Collection
    {
        return static::query()
            ->select('countries.id', 'countries.name', 'countries.slug', 'countries.image', 'continents.name AS continent_name')
            ->leftJoin('continents', 'continents.id', '=', 'countries.continent_id')
            ->where(fn ($q) => $q->where('countries.name', 'like', "%{$keyword}%")
                ->orWhere('continents.name', 'like', "%{$keyword}%"))
            ->orderBy('countries.name')
            ->limit($limit)
            ->get();
    }
}
