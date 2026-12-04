<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Khách sạn: thuộc 1 địa điểm (place_id).
 * Các cột albums / amenities / faqs / guest_insights lưu chuỗi JSON (controller json_decode khi hiển thị).
 */
class Hotel extends Model
{
    protected $guarded = ['id'];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // Khối "Trending now" trang chủ
    public static function trending(int $limit = 8): Collection
    {
        return static::query()
            ->select('hotels.*', 'places.slug AS place_slug')
            ->leftJoin('places', 'places.id', '=', 'hotels.place_id')
            ->where('hotels.is_trending', 1)
            ->orderByDesc('hotels.id')
            ->limit($limit)
            ->get();
    }

    /** Chi tiết khách sạn kèm thành phố, quốc gia, châu lục (breadcrumb). */
    public static function detail(int $id): ?self
    {
        return static::query()
            ->select('hotels.*', 'places.name AS place_name', 'places.slug AS place_slug', 'places.address AS place_address',
                'countries.name AS country_name', 'countries.slug AS country_slug',
                'continents.name AS continent_name', 'continents.slug AS continent_slug')
            ->leftJoin('places', 'places.id', '=', 'hotels.place_id')
            ->leftJoin('countries', 'countries.id', '=', 'places.country_id')
            ->leftJoin('continents', 'continents.id', '=', 'countries.continent_id')
            ->where('hotels.id', $id)
            ->first();
    }

    /**
     * Khách sạn của một địa điểm: trending trước, rồi rating cao, rồi giá thấp.
     *
     * @param int|array $exclude 1 id (bỏ chính khách sạn đang xem) hoặc mảng id (đã hiện khi bấm "More")
     */
    public static function byPlace(int $placeId, int $limit = 6, int|array $exclude = 0): Collection
    {
        $exclude = array_values(array_filter(array_map('intval', (array) $exclude)));

        return static::query()
            ->where('place_id', $placeId)
            ->when($exclude, fn ($q) => $q->whereNotIn('id', $exclude))
            ->orderByDesc('is_trending')
            ->orderByDesc('rating')
            ->orderBy('price')
            ->orderBy('id') // thứ tự ổn định giữa lần tải đầu và lần bấm "More"
            ->limit($limit)
            ->get();
    }

    // Tìm theo tên hoặc địa chỉ (ô tìm kiếm trên site)
    public static function search(string $keyword, int $limit = 20): Collection
    {
        return static::query()
            ->select('hotels.id', 'hotels.place_id', 'hotels.name', 'hotels.slug', 'hotels.address', 'hotels.price',
                'hotels.rating', 'hotels.image', 'hotels.thumbnail', 'places.slug AS place_slug')
            ->leftJoin('places', 'places.id', '=', 'hotels.place_id')
            ->where(fn ($q) => $q->where('hotels.name', 'like', "%{$keyword}%")
                ->orWhere('hotels.address', 'like', "%{$keyword}%"))
            ->limit($limit)
            ->get();
    }
}
