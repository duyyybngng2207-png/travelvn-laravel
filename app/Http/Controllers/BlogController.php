<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Pagination\LengthAwarePaginator;

// Trang tin tức công khai:
//   /news, /news/page/2  -> index($page): danh sách bài đã đăng, 6 bài / trang
//   /news/<slug>         -> detail($slug): chi tiết 1 bài
class BlogController extends Controller
{
    private const PER_PAGE = 6;
    private const CSS = ['plugins/colorbox/colorbox.css', 'styles/blog_styles.css', 'styles/blog_responsive.css'];
    private const JS = ['plugins/colorbox/jquery.colorbox-min.js', 'plugins/parallax-js-master/parallax.min.js', 'js/blog_custom.js'];

    public function index(int $page = 1)
    {
        $total = Post::where('is_published', 1)->count();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));

        // Số trang không hợp lệ (vd /news/page/99) -> 404
        abort_if($page < 1 || $page > $totalPages, 404);

        $posts = Post::published()->forPage($page, self::PER_PAGE)->get();

        return view('site.news', [
            'posts_list' => $posts,
            'latest_posts' => Post::published()->limit(4)->get(),
            'page' => $page,
            'total_pages' => $totalPages,
            'page_css' => self::CSS,
            'page_js' => self::JS,
        ]);
    }

    public function detail(string $slug)
    {
        // Link cũ dạng news/5 vẫn chạy: chuỗi toàn số -> tìm theo id
        $post = ctype_digit($slug)
            ? Post::withAuthor()->where('posts.id', (int) $slug)->first()
            : Post::withAuthor()->where('posts.slug', $slug)->first();

        // Không có bài hoặc bài còn là bản nháp -> 404
        abort_if(!$post || $post->is_published != 1, 404);

        // URL đang mở khác slug chuẩn -> 301 về URL chuẩn (tốt cho SEO)
        if (!empty($post->slug) && $slug !== $post->slug) {
            return redirect(url('news/' . $post->slug), 301);
        }

        return view('site.post_detail', [
            'post' => $post,
            // Sidebar "Other posts": tối đa 4 bài mới nhất, bỏ chính bài đang xem
            'other_posts' => Post::published()->where('posts.id', '!=', $post->id)->limit(4)->get(),
            'page_css' => [...self::CSS, 'styles/post_detail.css'],
            'page_js' => self::JS,
        ]);
    }
}
