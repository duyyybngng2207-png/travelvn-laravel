<?php

namespace App\Providers;

use App\Models\Country;
use App\Models\Post;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Link phân trang theo giao diện Bootstrap 5 (trang admin)
        Paginator::useBootstrapFive();

        // Footer trang công khai: 3 bài viết mới nhất + 12 quốc gia.
        // View composer chỉ chạy khi footer thực sự được vẽ, nên request AJAX (trả JSON) không tốn 2 truy vấn này.
        View::composer('site.partials.footer', function ($view) {
            $view->with('footer_posts', Post::published()->limit(3)->get());
            $view->with('footer_countries', Country::withStats(12));
        });
    }
}
