<?php

namespace App\Http\Controllers;

use App\Models\Continent;
use Illuminate\Support\Facades\DB;

/**
 * Trang "About us" (/about) dựng theo template Travelix gốc.
 */
class AboutController extends Controller
{
    /**
     * Khối "stats" so sánh 2 năm (js/about_custom.js tự tính % tăng/giảm).
     * LƯU Ý: số liệu mẫu - DB chưa có dữ liệu theo năm.
     */
    private const STATS = [
        'years' => ['last' => 2025, 'new' => 2026],
        'items' => [
            ['icon' => 'stats_1.png', 'type' => 'Travelers', 'x' => 1642, 'y' => 3527, 'color' => '#fa9e1b'],
            ['icon' => 'stats_2.png', 'type' => 'Bookings', 'x' => 1128, 'y' => 2147, 'color' => '#31124b'],
            ['icon' => 'stats_3.png', 'type' => 'Reviews', 'x' => 864, 'y' => 1530, 'color' => '#fa9e1b'],
            ['icon' => 'stats_4.png', 'type' => 'Partners', 'x' => 312, 'y' => 276, 'color' => '#31124b'],
        ],
    ];

    public function index()
    {
        // Dải quảng cáo: ảnh gốc là biển đảo châu Á -> trỏ tới châu Á (không có thì châu lục đầu tiên có giá)
        $withPrice = Continent::withStats()->whereNotNull('min_price');
        $promo = $withPrice->firstWhere('slug', 'asia') ?? $withPrice->first();

        return view('site.about', [
            // Milestones: số thật trong DB
            'milestones' => [
                ['icon' => 'milestone_1.png', 'value' => DB::table('continents')->count(), 'text' => 'Continents'],
                ['icon' => 'milestone_2.png', 'value' => DB::table('countries')->count(), 'text' => 'Countries'],
                ['icon' => 'milestone_3.png', 'value' => DB::table('places')->count(), 'text' => 'Destinations'],
                ['icon' => 'milestone_4.png', 'value' => DB::table('hotels')->count(), 'text' => 'Hotels'],
            ],
            'stats' => self::STATS,
            'promo' => $promo,
            'page_css' => ['styles/about_styles.css', 'styles/about_responsive.css'],
            // Thứ tự giống template gốc: GSAP + ScrollMagic cho bộ đếm, parallax cho banner
            'page_js' => [
                'plugins/greensock/TweenMax.min.js',
                'plugins/greensock/TimelineMax.min.js',
                'plugins/scrollmagic/ScrollMagic.min.js',
                'plugins/greensock/animation.gsap.min.js',
                'plugins/greensock/ScrollToPlugin.min.js',
                'plugins/parallax-js-master/parallax.min.js',
                'js/about_custom.js',
            ],
        ]);
    }
}
