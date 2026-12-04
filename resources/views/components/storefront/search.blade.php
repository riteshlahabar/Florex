{{--
 | Site search. A plain GET form to the search route, so a search is a real
 | URL that can be shared, bookmarked and paginated - the prototype filtered
 | an in-page array, which none of those things work with.
 --}}
<form class="search" action="{{ route('search') }}" method="get" role="search">
    <input
        type="search"
        name="q"
        value="{{ request('q') }}"
        placeholder="{{ setting('shop.search_placeholder') }}"
        aria-label="{{ setting('shop.search_placeholder') }}"
    >
    <button type="submit" aria-label="Search">&#9906;</button>
</form>
