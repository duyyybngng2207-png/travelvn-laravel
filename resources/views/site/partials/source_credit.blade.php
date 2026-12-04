{{-- [VIEW] Dòng ghi nguồn dưới nội dung crawl (trang thành phố, bài viết...). Bản ghi nhập tay (không có nguồn) thì không hiện. --}}
@php
/**
 * Dòng ghi nguồn cho nội dung crawl (yêu cầu của giấy phép CC BY-SA).
 * @var object $item  bản ghi places / posts có crawler_href, crawler_credit
 */
if (empty($item->crawler_credit) && empty($item->crawler_href)) {
    return;
}
@endphp
<div class="source_credit">
    <i class="fa fa-info-circle"></i>
    {{ (string) $item->crawler_credit }}
    @if (!empty($item->crawler_href))
        <a href="{{ $item->crawler_href }}" target="_blank" rel="noopener noreferrer">View original</a>
        &middot;
    @endif
    <a href="https://creativecommons.org/licenses/by-sa/4.0/" target="_blank" rel="noopener noreferrer license">License</a>
</div>
