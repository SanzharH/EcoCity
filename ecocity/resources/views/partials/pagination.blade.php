@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Постраничная навигация">
        <ul class="pagination__list">
            @if ($paginator->onFirstPage())
                <li><span class="pagination__link pagination__disabled" aria-disabled="true">‹ Назад</span></li>
            @else
                <li><a class="pagination__link" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Назад</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="pagination__gap">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="pagination__current" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="pagination__link" href="{{ $url }}" aria-label="Страница {{ $page }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="pagination__link" href="{{ $paginator->nextPageUrl() }}" rel="next">Вперёд ›</a></li>
            @else
                <li><span class="pagination__link pagination__disabled" aria-disabled="true">Вперёд ›</span></li>
            @endif
        </ul>
        <p class="pagination__summary">Показано {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} из {{ $paginator->total() }}</p>
    </nav>
@endif
