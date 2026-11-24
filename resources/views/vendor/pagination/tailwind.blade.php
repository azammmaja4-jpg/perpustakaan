@if ($paginator->hasPages())
    <div class="paginator">
        <p class="text-[11px]">
            Menampilkan
            <span class="font-semibold text-cream">{{ $paginator->firstItem() }}</span>
            –
            <span class="font-semibold text-cream">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-semibold text-cream">{{ $paginator->total() }}</span>
            data
        </p>

        <nav class="pagination" role="navigation" aria-label="Navigasi halaman">
            @if ($paginator->onFirstPage())
                <span class="page-link cursor-not-allowed opacity-40">&lsaquo;</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">&lsaquo;</a>
            @endif

            @php
                $start = max(1, $paginator->currentPage() - 2);
                $end = min($paginator->lastPage(), $start + 4);
                $start = max(1, $end - 4);
            @endphp

            @if ($start > 1)
                <a href="{{ $paginator->url(1) }}">1</a>
                @if ($start > 2)
                    <span class="cursor-default">…</span>
                @endif
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $paginator->currentPage())
                    <span aria-current="page"><span>{{ $page }}</span></span>
                @else
                    <a href="{{ $paginator->url($page) }}">{{ $page }}</a>
                @endif
            @endfor

            @if ($end < $paginator->lastPage())
                @if ($end < $paginator->lastPage() - 1)
                    <span class="cursor-default">…</span>
                @endif
                <a href="{{ $paginator->url($paginator->lastPage()) }}">{{ $paginator->lastPage() }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">&rsaquo;</a>
            @else
                <span class="page-link cursor-not-allowed opacity-40">&rsaquo;</span>
            @endif
        </nav>
    </div>
@endif
