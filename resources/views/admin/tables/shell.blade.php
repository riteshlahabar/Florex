{{--
    The one table on the panel.

    Every list screen renders through here, which is what makes the standard in
    docs/05-admin/tables.md true rather than aspirational: the highlighted
    header, the server-side pager, the sort arrows, the export buttons and the
    real empty state are written once. A screen declares its columns and a row
    partial and gets all of it.

    Handed by App\Support\Admin\DataTable: $rows (a paginator), $columns,
    $rowView, $tableQuery, $filterOptions, $emptyMessage, $searchPlaceholder,
    $sortKey, $formats.
--}}
<div>
    <div class="bar">
        <div class="grow">
            <label for="table-search">{{ $searchPlaceholder }}</label>
            {{-- Debounced: a keystroke per request would issue one query per letter typed. --}}
            <input
                id="table-search"
                type="search"
                wire:model.live.debounce.400ms="search"
                placeholder="{{ $searchPlaceholder }}"
                autocomplete="off"
            >
        </div>

        @foreach ($filterOptions as $key => $filter)
            <div class="field" style="flex:0 1 180px">
                <label for="filter-{{ $key }}">{{ $filter['label'] }}</label>
                <select id="filter-{{ $key }}" wire:model.live="filters.{{ $key }}">
                    {{-- "Any" is the empty string, which TableQuery reads as no choice made. --}}
                    <option value="">Any</option>
                    @foreach ($filter['options'] as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach

        <div class="field" style="flex:0 1 92px">
            <label for="table-per">Per page</label>
            <select id="table-per" wire:model.live="perPage">
                @foreach (\App\Support\Admin\DataTable::PER_PAGE_CHOICES as $choice)
                    <option value="{{ $choice }}">{{ $choice }}</option>
                @endforeach
            </select>
        </div>

        {{--
            Export is required on every list screen, and it exports what is on
            screen: the same filters, not the same page.
        --}}
        <div class="field right" style="flex:0 0 auto">
            <label>Export</label>
            @foreach ($formats as $format)
                <button type="button" wire:click="export('{{ $format->value }}')" wire:loading.attr="disabled">
                    {{ $format->label() }}
                </button>
            @endforeach
        </div>
    </div>

    @if ($rows->total() === 0)
        <div class="empty">
            @if ($tableQuery->isUnfiltered())
                {{-- Nothing here at all: say what the screen is for. --}}
                <p>{{ $emptyMessage }}</p>
            @else
                {{--
                    A filtered miss is a different screen from an empty one.
                    Telling someone who has just searched "add your first
                    product" sends them to create a duplicate of one that is
                    already there under another name.
                --}}
                <p>Nothing matches that search or filter.</p>
                <button type="button" wire:click="$set('search', ''); $set('filters', {})">Clear the filters</button>
            @endif
        </div>
    @else
        <div class="scroll">
            <table>
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th @if($column->numeric) style="text-align:right" @endif>
                                @if ($column->isSortable())
                                    <a
                                        href="#"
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

        <div style="margin-top:14px">
            {{-- Server-side always. $rows is a paginator, never a sliced collection. --}}
            {{ $rows->links() }}
        </div>
    @endif
</div>
