{{-- Nút phân trang trang /news, giống HTML bản CI: < 1 2 3 >
     Trang 1 là /news, các trang sau là /news/page/<số>. Biến: $page (trang hiện tại), $total_pages. --}}
@php
    $pageUrl = fn ($n) => $n === 1 ? url('news') : url('news/page/' . $n);
    // Hiện tối đa 2 số trang mỗi bên trang hiện tại
    $from = max(1, $page - 2);
    $to = min($total_pages, $page + 2);
@endphp
@if ($total_pages > 1)
<ul class="pagination">
    @if ($page > 1)
        <li class="page-item"><a href="{{ $pageUrl($page - 1) }}" class="page-link" rel="prev">&lt;</a></li>
    @endif
    @for ($n = $from; $n <= $to; $n++)
        @if ($n === $page)
            <li class="page-item active"><span class="page-link">{{ $n }}</span></li>
        @else
            <li class="page-item"><a href="{{ $pageUrl($n) }}" class="page-link">{{ $n }}</a></li>
        @endif
    @endfor
    @if ($page < $total_pages)
        <li class="page-item"><a href="{{ $pageUrl($page + 1) }}" class="page-link" rel="next">&gt;</a></li>
    @endif
</ul>
@endif
