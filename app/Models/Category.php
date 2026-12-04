<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Danh mục địa điểm (vd "Biển", "Núi"). Bảng categories: id, title, slug, description, created_at, updated_at
 */
class Category extends Model
{
    protected $guarded = ['id'];

    public function places(): HasMany
    {
        return $this->hasMany(Place::class);
    }

    /** Danh mục kèm số địa điểm (total_places), giá khách sạn thấp nhất (min_price), ảnh bìa (cover_image). */
    public static function withStats(?int $limit = null, int $offset = 0): Collection
    {
        return static::query()
            ->select('categories.*')
            ->selectRaw('COUNT(places.id) AS total_places')
            ->selectRaw('(SELECT MIN(h.price) FROM hotels h JOIN places hp ON hp.id = h.place_id
                WHERE hp.category_id = categories.id AND h.price > 0) AS min_price')
            ->selectRaw("(SELECT p.image FROM places p
                WHERE p.category_id = categories.id AND p.image IS NOT NULL AND p.image != ''
                ORDER BY p.id ASC LIMIT 1) AS cover_image")
            ->leftJoin('places', 'places.category_id', '=', 'categories.id')
            ->groupBy('categories.id')
            ->orderBy('categories.id')
            ->when($limit !== null, fn ($q) => $q->offset($offset)->limit($limit))
            ->get();
    }
}
