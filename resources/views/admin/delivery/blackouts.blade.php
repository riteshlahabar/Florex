<x-admin.layout title="Closed days" :breadcrumbs="['Delivery' => null, 'Closed days' => null]">
    <form method="POST" action="{{ route('admin.delivery.blackouts.store') }}" class="theme-form" novalidate>
        @csrf
        <x-admin.card title="Closed days">

            <div class="row g-3">
                <x-admin.field name="date" label="Date" :required="true" help="dd-mm-yyyy" col="col-md-4">
                    <input id="date" class="form-control" name="date" value="{{ old('date') }}" required placeholder="14-02-2027"
                           aria-invalid="{{ $errors->has('date') ? 'true' : 'false' }}" aria-describedby="date-error">
                </x-admin.field>
                <x-admin.field name="reason" label="Reason" help="Staff-facing, e.g. Diwali." col="col-md-8">
                    <input id="reason" class="form-control" name="reason" value="{{ old('reason') }}" maxlength="255"
                           aria-invalid="{{ $errors->has('reason') ? 'true' : 'false' }}" aria-describedby="reason-error">
                </x-admin.field>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Add closed day</button>
            </div>
        </x-admin.card>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.blackouts.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\BlackoutDatesTable::HEADINGS"
        matched-on="Date"
    />

    <livewire:admin.delivery.blackout-dates-table />
</x-admin.layout>
