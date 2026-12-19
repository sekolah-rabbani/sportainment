@if ($paginator->hasPages())
    <nav class="adm-pager" role="navigation" aria-label="Navigasi halaman">
        <div class="adm-pager-info">
            @if (method_exists($paginator, 'total'))
                Menampilkan {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }}
                dari {{ $paginator->total() }} data
            @else
                Halaman {{ $paginator->currentPage() }}
            @endif
        </div>

        <div class="adm-pager-links">
            @if ($paginator->onFirstPage())
                <span class="adm-pager-btn is-disabled" aria-disabled="true">
                    <i class="fa-solid fa-chevron-left"></i>
                </span>
            @else
                <a class="adm-pager-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
            @endif

            @foreach ($elements ?? [] as $element)
                @if (is_string($element))
                    <span class="adm-pager-btn is-disabled">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="adm-pager-btn is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="adm-pager-btn" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="adm-pager-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
            @else
                <span class="adm-pager-btn is-disabled" aria-disabled="true">
                    <i class="fa-solid fa-chevron-right"></i>
                </span>
            @endif
        </div>
    </nav>
@endif
