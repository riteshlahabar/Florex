{{-- Close a slot on one date, or open it again, under its badge on the calendar. --}}

@if ($slot->closureId !== null)
    <form novalidate method="POST" action="{{ route('admin.delivery.slot-closures.destroy', $slot->closureId) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-link btn-xs p-0" aria-label="Open {{ $slot->label }} on {{ \App\Support\Dates::date($slot->date) }}">Open slot</button>
    </form>
@else
    <form novalidate method="POST" action="{{ route('admin.delivery.slot-closures.store') }}">
        @csrf
        <input type="hidden" name="date" value="{{ \App\Support\Dates::date($slot->date) }}">
        <input type="hidden" name="delivery_slot_id" value="{{ $slot->slotId }}">
        <button type="submit" class="btn btn-link btn-xs p-0 txt-danger" aria-label="Close {{ $slot->label }} on {{ \App\Support\Dates::date($slot->date) }}">Close slot</button>
    </form>
@endif
