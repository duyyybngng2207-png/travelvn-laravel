<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Đánh giá của khách theo khách sạn.
 * LUỒNG: khách có đơn "Completed" viết đánh giá -> lưu is_approved = 0 -> admin duyệt -> hiện ra site.
 */
class Review extends Model
{
    protected $guarded = ['id'];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }
}
