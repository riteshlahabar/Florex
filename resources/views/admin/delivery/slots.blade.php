@php($form = \App\Support\Admin\FormState::main('slot'))
<x-admin.layout title="Delivery slots" :breadcrumbs="['Delivery' => null, 'Slots' => null]">
    <x-admin.card title="Delivery slots">
        <x-slot:sub>
            Business rule 4: a slot can sell out. Capacity is how many orders FLOREX will
            accept in that window on any one date &mdash; the lever for a busy weekend.
            <strong>Closing the last slot closes checkout for every customer</strong>, because
            there is then no date to deliver on.
        </x-slot:sub>
    </x-admin.card>

    <form method="POST" action="{{ route('admin.delivery.slots.store') }}" class="theme-form">
        @csrf
        {{ $form->marker() }}
        <x-admin.card title="Add a slot">
            <div class="row g-3">
                <x-admin.field :form="$form" name="label" label="Label" :required="true" col="col-md-6"
                               help="Customers read this at checkout, so write it as you want it shown.">
                    <input id="label" class="form-control" name="label" value="{{ $form->old('label') }}" placeholder="9 AM - 12 noon" required>
                </x-admin.field>
                <x-admin.field :form="$form" name="start_time" label="Starts" :required="true" col="col-md-3">
                    <input id="start_time" class="form-control" name="start_time" type="time" value="{{ $form->old('start_time') }}" required>
                </x-admin.field>
                <x-admin.field :form="$form" name="end_time" label="Ends" :required="true" col="col-md-3">
                    <input id="end_time" class="form-control" name="end_time" type="time" value="{{ $form->old('end_time') }}" required>
                </x-admin.field>
                <x-admin.field :form="$form" name="capacity" label="Capacity" :required="true" col="col-md-6"
                               help="Orders per date. 0 stops new bookings without affecting orders already in it.">
                    <input id="capacity" class="form-control" name="capacity" value="{{ $form->old('capacity') }}" inputmode="numeric" required>
                </x-admin.field>
                <x-admin.field :form="$form" name="sort_order" label="Order shown" col="col-md-3">
                    <input id="sort_order" class="form-control" name="sort_order" value="{{ $form->old('sort_order', 0) }}" inputmode="numeric">
                </x-admin.field>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1" @checked($form->old('is_active', true))>
                        <label class="form-check-label" for="is_active">Open for booking</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Add slot</button>
            </div>
        </x-admin.card>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.slots.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\SlotsTable::HEADINGS"
        matched-on="Label"
    />

    <livewire:admin.delivery.slots-table />
</x-admin.layout>
