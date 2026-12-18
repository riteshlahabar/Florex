{{-- The delete icon in a list row. Asks first; the Action refuses a record still in use. --}}
@props(['action', 'name'])

<form novalidate method="POST" action="{{ $action }}" class="d-inline"
      onsubmit="return confirm({{ Illuminate\Support\Js::from("Delete {$name} permanently?") }});">
    @csrf
    @method('DELETE')
    <button type="submit" class="row-icon row-icon-danger" title="Delete" aria-label="Delete {{ $name }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6M14 11v6"/></svg>
    </button>
</form>
