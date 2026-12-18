{{-- The edit icon in a list row. Inline SVG: feather would not redraw after a Livewire update. --}}
@props(['href', 'name'])

<a href="{{ $href }}" class="row-icon" title="Edit" aria-label="Edit {{ $name }}">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
</a>
