<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tin nhắn khách gửi từ form liên hệ. Bảng contacts không có cột updated_at.
 */
class Contact extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];
}
