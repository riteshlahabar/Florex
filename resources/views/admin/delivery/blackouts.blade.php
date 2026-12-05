<x-admin.layout title="Blackout dates">
    <h1>Blackout dates</h1>
    <p class="sub">
        Days FLOREX does not deliver at all. Customers cannot pick a blacked-out date.
        Orders already booked for it are <strong>not</strong> cancelled &mdash; you are told how many to handle.
        See the load per day on the <a href="{{ route('admin.delivery.calendar') }}">delivery calendar</a>.
    </p>

    <form method="POST" action="{{ route('admin.delivery.blackouts.store') }}" class="card" style="max-width:560px;margin-bottom:24px" novalidate>
        @csrf
        <div class="row">
            <x-admin.field name="date" label="Date" :required="true" help="dd-mm-yyyy">
                <input id="date" name="date" value="{{ old('date') }}" required placeholder="14-02-2027"
                       aria-invalid="{{ $errors->has('date') ? 'true' : 'false' }}" aria-describedby="date-error">
            </x-admin.field>
            <x-admin.field name="reason" label="Reason" help="Staff-facing, e.g. Diwali.">
                <input id="reason" name="reason" value="{{ old('reason') }}" maxlength="255"
                       aria-invalid="{{ $errors->has('reason') ? 'true' : 'false' }}" aria-describedby="reason-error">
            </x-admin.field>
        </div>
        <button type="submit" class="btn brand">Black out this date</button>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.blackouts.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\BlackoutDatesTable::HEADINGS"
        matched-on="Date"
    />

    <livewire:admin.delivery.blackout-dates-table />
</x-admin.layout>
