<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bài viết / tin tức. Chỉ bài is_published = 1 mới hiện ra trang /news.
 */
class Post extends Model
{
    protected $guarded = ['id'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /** posts.* kèm các cột tác giả (bí danh author_* để không trùng tên cột của posts). */
    public static function withAuthor(): Builder
    {
        return static::query()
            ->select('posts.*', 'authors.name AS author_name', 'authors.slug AS author_slug',
                'authors.avatar AS author_avatar', 'authors.job_title AS author_job_title',
                'authors.bio AS author_bio', 'authors.social_links AS author_social_links',
                'authors.crawler_href AS author_href')
            ->leftJoin('authors', 'authors.id', '=', 'posts.author_id');
    }

    /** Bài đã đăng, mới nhất lên đầu (trang /news, sidebar, footer). */
    public static function published(): Builder
    {
        return static::withAuthor()->where('posts.is_published', 1)->orderByDesc('posts.id');
    }
}
