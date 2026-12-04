<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Địa điểm = thành phố (vd Phu Quoc, Paris). Thuộc 1 quốc gia, có nhiều khách sạn.
 * Bảng places: id, category_id, country_id, name, slug, address, image, content, rating, is_featured, crawler_href, ...
 */
class Place extends Model
{
    protected $guarded = ['id'];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function hotels(): HasMany
    {
        return $this->hasMany(Hotel::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** places.* kèm tên danh mục, quốc gia, châu lục (dùng cho breadcrumb và admin). */
    public static function withDetails(): Builder
    {
        return static::query()
            ->select('places.*', 'categories.title AS category_name',
                'countries.name AS country_name', 'countries.slug AS country_slug',
                'continents.name AS continent_name', 'continents.slug AS continent_slug')
            ->leftJoin('categories', 'categories.id', '=', 'places.category_id')
            ->leftJoin('countries', 'countries.id', '=', 'places.country_id')
            ->leftJoin('continents', 'continents.id', '=', 'countries.continent_id');
    }

    /** Tìm theo id (chuỗi toàn số) hoặc slug - link cũ dạng place/2 vẫn chạy. */
    public static function findByKey(string $key): ?self
    {
        return ctype_digit($key)
            ? static::withDetails()->where('places.id', (int) $key)->first()
            : static::withDetails()->where('places.slug', $key)->first();
    }

    /**
     * Khối "the best offers" trang chủ: mỗi châu lục 1 thành phố (mới nhất, đã có khách sạn).
     */
    public static function homePlaces(int $limit = 6): Collection
    {
        return static::query()
            ->select('places.*', 'categories.title AS category_name', 'countries.name AS country_name', 'countries.slug AS country_slug')
            ->leftJoin('categories', 'categories.id', '=', 'places.category_id')
            ->join('countries', 'countries.id', '=', 'places.country_id')
            // Chỉ giữ địa điểm có id lớn nhất (có khách sạn) trong châu lục của nó
            ->whereRaw('places.id = (SELECT MAX(p2.id) FROM places p2
                JOIN countries c2 ON c2.id = p2.country_id
                WHERE c2.continent_id = countries.continent_id
                AND EXISTS (SELECT 1 FROM hotels h WHERE h.place_id = p2.id))')
            ->orderByDesc('places.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Thành phố của một quốc gia, có lọc/sắp xếp (trang country/<slug>).
     *
     * @param array $filters ['name' => ''|'asc'|'desc', 'stars' => 0..5] - đã được controller kiểm tra
     */
    public static function byCountry(int $countryId, array $filters = []): Collection
    {
        return static::query()
            ->where('country_id', $countryId)
            ->when(!empty($filters['stars']), fn ($q) => $q->where('rating', $filters['stars']))
            ->when(!empty($filters['name']), fn ($q) => $q->orderBy('name', $filters['name']))
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->get();
    }

    // Tìm theo tên hoặc địa chỉ (ô tìm kiếm)
    public static function search(string $keyword, int $limit = 5): Collection
    {
        return static::query()
            ->select('id', 'name', 'slug', 'address', 'image')
            ->where(fn ($q) => $q->where('name', 'like', "%{$keyword}%")
                ->orWhere('address', 'like', "%{$keyword}%"))
            ->limit($limit)
            ->get();
    }
}
