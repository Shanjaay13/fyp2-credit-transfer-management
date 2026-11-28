@if($pages->hasPages())
<nav class="comm-page-controls" aria-label="{{ $label }} pagination">
    @if($pages->previousPageUrl())<a class="comm-button" href="{{ $pages->previousPageUrl() }}" rel="prev">{{ $previous }}</a>@else<span class="comm-page-disabled">{{ $previous }}</span>@endif
    <span>Page {{ $pages->currentPage() }} of {{ $pages->lastPage() }}</span>
    @if($pages->nextPageUrl())<a class="comm-button" href="{{ $pages->nextPageUrl() }}" rel="next">{{ $next }}</a>@else<span class="comm-page-disabled">{{ $next }}</span>@endif
</nav>
@endif
