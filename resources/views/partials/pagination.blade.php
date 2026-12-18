@if ($paginator->hasPages())
    <nav class="space_pagination" role="navigation" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="page_link disabled" aria-disabled="true">Précédent</span>
        @else
            <a class="page_link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="page_link disabled">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="page_link current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="page_link" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="page_link" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a>
        @else
            <span class="page_link disabled" aria-disabled="true">Suivant</span>
        @endif
    </nav>
@endif
