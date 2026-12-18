{{--
    The page links of the shared table's bottom bar, right-aligned beside the
    "Per page" selector and the count. They wrap rather than overflow on a
    phone, and nothing renders when there is only one page.

    Handed by Livewire's paginator: $paginator, $elements.
--}}
<div class="pagination-primary ms-auto">
    @if ($paginator->hasPages())
        <nav aria-label="Pages">
            <ul class="pagination flex-wrap mb-0">
                <li @class(['page-item', 'disabled' => $paginator->onFirstPage()])>
                    <button type="button" class="page-link" wire:click="previousPage" wire:loading.attr="disabled"
                            x-on:click="document.body.scrollIntoView()" aria-label="Previous page" @disabled($paginator->onFirstPage())>&lsaquo;</button>
                </li>

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="page-item disabled" aria-hidden="true"><span class="page-link">{{ $element }}</span></li>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page === $paginator->currentPage())
                                <li class="page-item active" wire:key="page-{{ $page }}" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                            @else
                                <li class="page-item" wire:key="page-{{ $page }}">
                                    <button type="button" class="page-link" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled"
                                            x-on:click="document.body.scrollIntoView()" aria-label="Page {{ $page }}">{{ $page }}</button>
                                </li>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                <li @class(['page-item', 'disabled' => ! $paginator->hasMorePages()])>
                    <button type="button" class="page-link" wire:click="nextPage" wire:loading.attr="disabled"
                            x-on:click="document.body.scrollIntoView()" aria-label="Next page" @disabled(! $paginator->hasMorePages())>&rsaquo;</button>
                </li>
            </ul>
        </nav>
    @endif
</div>
