<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tác giả bài viết (do crawler tạo). Bài viết trỏ tới tác giả qua posts.author_id.
 */
class Author extends Model
{
    protected $guarded = ['id'];
}
