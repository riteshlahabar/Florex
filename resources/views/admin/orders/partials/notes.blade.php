{{-- Notes between staff, newest first. Never shown to the customer. --}}
<x-admin.card title="Internal notes" sub="Only staff see these. The customer does not.">
    @if (auth('admin')->user()?->can('orders.fulfil'))
        <form novalidate method="POST" action="{{ route('admin.orders.notes.store', $order->order_number) }}" class="theme-form mb-4">
            @csrf
            <div class="row g-3">
                <x-admin.field name="internal_note" label="Note" :required="true" col="col-12">
                    <textarea id="internal_note" class="form-control" name="internal_note" rows="2" maxlength="1000" required
                              @error('internal_note') aria-invalid="true" aria-describedby="internal_note-error" @enderror>{{ old('internal_note') }}</textarea>
                </x-admin.field>
                <div class="col-12"><button type="submit" class="btn btn-primary">Add note</button></div>
            </div>
        </form>
    @endif

    @forelse ($order->internalNotes as $note)
        <div @class(['border-top pt-2 mt-2' => ! $loop->first])>
            <p class="mb-1 text-break" style="white-space: pre-line">{{ $note->body }}</p>
            <p class="f-light small mb-0">{{ $note->author?->name ?? 'Unknown' }} &middot; {{ \App\Support\Dates::dateTime($note->created_at) }}</p>
        </div>
    @empty
        <p class="f-light mb-0">No notes yet.</p>
    @endforelse
</x-admin.card>
