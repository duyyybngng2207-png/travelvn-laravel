{{-- [VIEW] Khối "What guests say" trên trang khách sạn (nạp trong site/hotel_detail.blade.php).
Dữ liệu: cột hotels.guest_insights do crawler (Brand::hotelInsights) lưu -> HomeController::hotel() json_decode thành $insights. --}}
@php
/**
 * Tổng hợp đánh giá của khách trên KAYAK (cột hotels.guest_insights, crawl cùng khách sạn).
 * Đây là số liệu / tóm tắt của KAYAK, KHÔNG phải đánh giá của khách trên site (phần "Reviews" bên dưới).
 * @var array  $insights  xem database/migrations/2026-11-19_hotels_guest_insights.sql
 * @var object $hotel
 */
if (empty($insights) || !is_array($insights)) {
    return;
}
$list = function ($key) use ($insights) {
    return (isset($insights[$key]) && is_array($insights[$key])) ? $insights[$key] : [];
};
$histogram  = $list('histogram');
$categories = $list('categories');
$providers  = $list('providers');
$mentions   = $list('mentions');
$qa         = $list('qa');
$tips       = $list('tips');
$max_count  = $histogram ? max(array_map(function ($h) { return (int) ($h['count'] ?? 0); }, $histogram)) : 0;
@endphp
<div class="hotel_section guest_insights">
    <div class="reviews_title">What guests say</div>

    <div class="gi_top">
        @if (isset($insights['score']))
            <div class="gi_score_card">
                <div class="gi_score">{{ number_format((float) $insights['score'], 1) }}<small>/10</small></div>
                <div class="gi_score_label">{{ $insights['label'] ?? '' }}</div>
                @if (!empty($insights['count']))
                    <div class="gi_score_count">{{ number_format((int) $insights['count']) }} verified ratings</div>
                @endif
            </div>
        @endif

        @if ($histogram)
            <ul class="gi_histogram">
                @foreach ($histogram as $h)
                    @php
$w = $max_count > 0 ? round((int) $h['count'] / $max_count * 100) : 0;
@endphp
                    <li>
                        <span class="gi_hist_label">{{ $h['label'] ?? '' }}</span>
                        <span class="gi_hist_bar"><span style="width:{{ (int) $w }}%"></span></span>
                        <span class="gi_hist_count">{{ number_format((int) ($h['count'] ?? 0)) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($categories)
        <div class="gi_categories">
            @foreach ($categories as $c)
                @php
$s = (float) ($c['score'] ?? 0);
@endphp
                <div class="gi_category">
                    <div class="gi_category_head">
                        <span>{{ $c['label'] ?? '' }}</span>
                        <strong>{{ rtrim(rtrim(number_format($s, 1), '0'), '.') }}</strong>
                    </div>
                    <div class="gi_category_bar"><span style="width:{{ (int) round(min($s, 10) * 10) }}%"></span></div>
                </div>
            @endforeach
        </div>
    @endif

    @if (!empty($insights['summary']))
        <div class="gi_summary">
            <div class="gi_summary_title"><i class="fa fa-quote-left"></i> Summary of reviews</div>
            <p>{{ $insights['summary'] }}</p>
        </div>
    @endif

    @if ($mentions)
        <div class="gi_mentions">
            <span class="gi_mentions_label">Guests often mention:</span>
            @foreach ($mentions as $m)
                <span class="gi_mention">{{ $m }}</span>
            @endforeach
        </div>
    @endif

    @if ($qa || $tips)
        <div class="gi_tabs">
            @if ($qa)
                <div class="gi_block">
                    <div class="gi_block_title"><i class="fa fa-comments-o"></i> Q&amp;A from reviews</div>
                    @foreach ($qa as $i => $item)
                        <details class="hotel_faq"{{ $i === 0 ? ' open' : '' }}>
                            <summary>{{ $item['question'] ?? '' }}</summary>
                            <p>{{ $item['answer'] ?? '' }}</p>
                        </details>
                    @endforeach
                </div>
            @endif
            @if ($tips)
                <div class="gi_block">
                    <div class="gi_block_title"><i class="fa fa-lightbulb-o"></i> Tips from guests</div>
                    <ul class="gi_tips">
                        @foreach ($tips as $t)
                            <li>
                                <strong>{{ $t['title'] ?? '' }}</strong>
                                <span>{{ $t['text'] ?? '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    @if ($providers)
        <div class="gi_providers">
            <span class="gi_mentions_label">Score by provider:</span>
            @foreach ($providers as $p)
                <span class="gi_provider">
                    <strong>{{ $p['name'] ?? '' }}</strong>
                    {{ number_format((float) ($p['score'] ?? 0), 1) }}/10
                    @if (!empty($p['reviews']))
                        <small>({{ number_format((int) $p['reviews']) }} review{{ (int) $p['reviews'] > 1 ? 's' : '' }})</small>
                    @endif
                </span>
            @endforeach
        </div>
    @endif

    <div class="gi_disclaimer">
        <i class="fa fa-info-circle"></i>
        Ratings and AI-generated summaries from
        @if (!empty($hotel->crawler_href))
            <a href="{{ $hotel->crawler_href }}" target="_blank" rel="noopener noreferrer nofollow">KAYAK</a>.
        @else
            KAYAK.
        @endif
        AI can make mistakes. Reviews written by our own guests are shown below.
    </div>
</div>
