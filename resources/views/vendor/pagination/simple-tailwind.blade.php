{{-- The short "Previous / Next" page links, used by simplePaginate().
     Laravel made this file. I published it and restyled it to match the rest of the app. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-2">
        {{-- Previous page. Greyed out text (not a link) on the first page. --}}
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="inline-flex min-h-11 items-center rounded-xl border-2 border-gray-200 bg-white px-4 font-semibold text-gray-500">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-11 items-center rounded-xl border-2 border-brand-800 bg-white px-4 font-semibold text-brand-900 hover:bg-brand-50">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        {{-- Next page. Greyed out text (not a link) on the last page. --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-11 items-center rounded-xl border-2 border-brand-800 bg-white px-4 font-semibold text-brand-900 hover:bg-brand-50">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span aria-disabled="true" class="inline-flex min-h-11 items-center rounded-xl border-2 border-gray-200 bg-white px-4 font-semibold text-gray-500">
                {!! __('pagination.next') !!}
            </span>
        @endif
    </nav>
@endif
