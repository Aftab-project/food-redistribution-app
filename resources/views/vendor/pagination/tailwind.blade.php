{{-- The page links under long lists, like Notifications and Manage users.
     Laravel made this file. I published it with "php artisan vendor:publish --tag=laravel-pagination"
     and restyled it to match the rest of the app. The page you're on is marked with
     aria-current="page" and bold text with an outline, so it doesn't rely on colour alone. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="space-y-3">

        {{-- "Showing 1 to 20 of 45 results" --}}
        <p class="text-sm text-gray-700">
            {!! __('Showing') !!}
            <span class="font-bold">{{ $paginator->firstItem() }}</span>
            {!! __('to') !!}
            <span class="font-bold">{{ $paginator->lastItem() }}</span>
            {!! __('of') !!}
            <span class="font-bold">{{ $paginator->total() }}</span>
            {!! __('results') !!}
        </p>

        <ul class="flex flex-wrap items-center gap-2">
            {{-- Previous page. Greyed out text (not a link) on the first page. --}}
            <li>
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="inline-flex min-h-11 items-center rounded-xl border-2 border-gray-200 bg-white px-4 font-semibold text-gray-500">
                        {!! __('pagination.previous') !!}
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-11 items-center rounded-xl border-2 border-brand-800 bg-white px-4 font-semibold text-brand-900 hover:bg-brand-50">
                        {!! __('pagination.previous') !!}
                    </a>
                @endif
            </li>

            {{-- The page numbers, with "..." where some are skipped --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-hidden="true" class="px-2 text-gray-600">{{ $element }}</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl bg-brand-800 px-3 font-bold text-white ring-2 ring-brand-800 ring-offset-2">
                                    <span class="sr-only">{{ __('Page') }}</span> {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border-2 border-gray-300 bg-white px-3 font-semibold text-gray-900 hover:border-brand-800 hover:bg-brand-50">
                                    {{ $page }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            {{-- Next page. Greyed out text (not a link) on the last page. --}}
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-11 items-center rounded-xl border-2 border-brand-800 bg-white px-4 font-semibold text-brand-900 hover:bg-brand-50">
                        {!! __('pagination.next') !!}
                    </a>
                @else
                    <span aria-disabled="true" class="inline-flex min-h-11 items-center rounded-xl border-2 border-gray-200 bg-white px-4 font-semibold text-gray-500">
                        {!! __('pagination.next') !!}
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
