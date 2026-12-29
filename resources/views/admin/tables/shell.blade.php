{{--
    The one table on the panel, in Cuba's markup: a card holding a filter row of
    `form-control` / `form-select` inputs, a `table-responsive` Bootstrap table
    with a highlighted `bg-primary` header, and Cuba's `pagination-primary`.

    Every list screen renders through here: the highlighted header, the
    server-side pager, the sort arrows, the export buttons and the real empty
    state are written once. A screen declares its columns and a row partial.

    Handed by App\Support\Admin\DataTable: $rows (a paginator), $columns,
    $rowView, $tableQuery, $filterOptions, $emptyMessage, $searchPlaceholder,
    $sortKey, $formats.
--}}
<div class="card">
    <div class="card-body">
        <div class="row g-3 align-items-end mb-4">
            @if ($searchPlaceholder !== '')
            <div class="col-lg-4 col-md-6">
                <label class="form-label" for="table-search">{{ $searchPlaceholder }}</label>
                {{-- Debounced: a keystroke per request would issue one query per letter typed. --}}
                <input
                    id="table-search"
                    class="form-control"
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    placeholder="{{ $searchPlaceholder }}"
                    autocomplete="off"
                >
            </div>
            @endif

            {{-- Up to two filters fit beside the search; more start a second row. --}}
            @if ($searchPlaceholder !== '' && count($filterOptions) > 2)
                <div class="w-100 m-0 p-0"></div>
            @endif

            @foreach ($filterOptions as $key => $filter)
                {{-- Five share the row equally, so export stays beside them; more wrap, three to a row. --}}
                <div @class(['col-md-4 col-sm-6', 'col-lg-2' => count($filterOptions) <= 4, 'col-lg' => count($filterOptions) === 5, 'col-xxl-2' => count($filterOptions) > 5])>
                    <label class="form-label" for="filter-{{ $key }}">{{ $filter['label'] }}</label>
                    @switch($filter['type'] ?? 'select')
                        @case('date')
                            <x-admin.date-input :name="'filter-'.$key" :label="$filter['label']" wire:model.live.debounce.400ms="filters.{{ $key }}" />
                            @break
                        @case('pincode')
                            <input id="filter-{{ $key }}" class="form-control" type="text" inputmode="numeric" maxlength="6"
                                   placeholder="6 digits" autocomplete="off" wire:model.live.debounce.400ms="filters.{{ $key }}">
                            @break
                        @default
                            <select id="filter-{{ $key }}" class="form-select" wire:model.live="filters.{{ $key }}">
                                {{-- "Any" is the empty string, which TableQuery reads as no choice made. --}}
                                @unless ($filter['required'] ?? false)
                                    <option value="">Any</option>
                                @endunless
                                @foreach ($filter['options'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                    @endswitch
                </div>
            @endforeach

            {{-- Export: the same filters, not the same page. Off on import-only screens. --}}
            @if ($formats !== [])
            <div class="col-auto ms-auto">
                <label class="form-label d-block">Export</label>
                <div class="btn-group" role="group" aria-label="Export">
                    @foreach ($formats as $format)
                        <button type="button" class="btn btn-outline-primary" wire:click="export('{{ $format->value }}')" wire:loading.attr="disabled">
                            {{ $format->label() }}
                        </button>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        @if ($rows->total() === 0)
            <div class="text-center py-5">
                @if ($tableQuery->isUnfiltered())
                    {{-- Nothing here at all: say what the screen is for. --}}
                    <p class="f-light mb-0">{{ $emptyMessage }}</p>
                @else
                    {{--
                        A filtered miss is a different screen from an empty one:
                        "add your first product" would send someone to create a
                        duplicate of one already there under another name.
                    --}}
                    <p class="f-light">Nothing matches that search or filter.</p>
                    <button type="button" class="btn btn-light" wire:click="$set('search', ''); $set('filters', {})">Clear the filters</button>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="bg-primary">
                        <tr>
                            @foreach ($columns as $column)
                                <th scope="col" @class(['text-end' => $column->align === 'end', 'text-center' => $column->align === 'center']) @style(["width: {$column->width}" => $column->width !== null])>
                                    @if ($column->isSortable())
                                        <a
                                            href="#"
                                            class="text-white"
                                            wire:click.prevent="sortBy('{{ $column->key }}')"
                                            aria-sort="{{ $sortKey === $column->key ? ($tableQuery->sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}"
                                        >
                                            {{ $column->label }}
                                            @if ($sortKey === $column->key)
                                                <span class="dir">{{ $tableQuery->sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                            @endif
                                        </a>
                                    @else
                                        {{ $column->label }}
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @include($rowView, ['row' => $row, 'columns' => $columns])
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Server-side always. $rows is a paginator, never a sliced collection. --}}
            <div class="d-flex flex-wrap align-items-center gap-3 mt-4">
                <div class="d-flex align-items-center gap-2">
                    <label class="form-label text-nowrap mb-0" for="table-per">Per page</label>
                    <select id="table-per" class="form-select w-auto" wire:model.live="perPage">
                        @foreach (\App\Support\Admin\DataTable::PER_PAGE_CHOICES as $choice)
                            <option value="{{ $choice }}">{{ $choice }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="f-light mb-0">Showing {{ $rows->firstItem() }} to {{ $rows->lastItem() }} of {{ $rows->total() }}</p>
                {{ $rows->onEachSide(1)->links('admin.tables.pagination') }}
            </div>
        @endif
    </div>
</div>
