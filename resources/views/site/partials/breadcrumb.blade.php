{{-- [VIEW] Thanh breadcrumb dạng nhãn (Châu lục > Quốc gia > Thành phố > Khách sạn), dùng ở trang quốc gia / thành phố / khách sạn. --}}
@php
/**
 * Breadcrumb dạng nhãn: [🌐 Asia] › [🚩 Vietnam] › [📍 Phu Quoc] (› [🛏 Khách sạn]).
 * @var array $crumbs [['label' => 'Asia', 'url' => '...', 'icon' => 'fa-globe'], ..., ['label' => 'Trang hiện tại', 'icon' => '...']]
 *                    Mục cuối là trang hiện tại (không có link). NULL trong mảng được bỏ qua.
 *                    icon: class Font Awesome 4.7 (châu lục fa-globe, quốc gia fa-flag, thành phố fa-map-marker, khách sạn fa-bed).
 */
$crumbs = isset($crumbs) ? array_values(array_filter($crumbs)) : [];
// Chỉ 1 mục (không có cấp trên) thì không cần breadcrumb
if (count($crumbs) < 2) {
    return;
}
@endphp
<nav class="site_breadcrumb" aria-label="breadcrumb">
    <ol>
        @foreach ($crumbs as $i => $crumb)
            @php
$is_last = ($i === count($crumbs) - 1);
            $icon    = !empty($crumb['icon']) ? $crumb['icon'] : 'fa-map-marker';
            $inner   = '<i class="fa ' . e($icon) . '" aria-hidden="true"></i><span>' . e($crumb['label']) . '</span>';
@endphp
            @if ($i > 0)
                <li class="site_breadcrumb_sep" aria-hidden="true"><i class="fa fa-angle-right"></i></li>
            @endif
            <li class="site_breadcrumb_item{{ $is_last ? ' is_current' : '' }}"{!! $is_last ? ' aria-current="page"' : '' !!}>
                @if (!empty($crumb['url']) && !$is_last)
                    <a href="{{ $crumb['url'] }}">{!! $inner !!}</a>
                @else
                    <span class="site_breadcrumb_label">{!! $inner !!}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
