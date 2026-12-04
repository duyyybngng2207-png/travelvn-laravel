<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tài khoản đăng nhập trang quản trị. Bảng users: id, username, password (password_hash), role, created_at, updated_at
 */
class User extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['password'];
}
