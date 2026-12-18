@if ($paginator->hasPages())
<nav class="paginasi" role="navigation" aria-label="Halaman">
    @if ($paginator->onFirstPage())
        <span>&laquo; Sebelumnya</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo; Sebelumnya</a>
    @endif

    @foreach ($elements as $element)
        @if (is_string($element))<span>{{ $element }}</span>@endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())<strong>{{ $page }}</strong>
                @else<a href="{{ $url }}">{{ $page }}</a>@endif
            @endforeach
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya &raquo;</a>
    @else
        <span>Berikutnya &raquo;</span>
    @endif
</nav>
@endif
