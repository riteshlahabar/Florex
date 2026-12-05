<x-admin.layout title="Delivery slots">
    <h1>Delivery slots</h1>
    <p class="sub">
        Business rule 4: a slot can sell out. Capacity is how many orders FLOREX will
        accept in that window on any one date &mdash; the lever for a busy weekend.
        <strong>Closing the last slot closes checkout for every customer</strong>, because
        there is then no date to deliver on.
    </p>

    <h2 style="font-size:16px">Add a slot</h2>
    <form method="POST" action="{{ route('admin.delivery.slots.store') }}" style="max-width:560px;margin-bottom:28px">
        @csrf
        <p>
            <label for="label">Label <span class="req">*</span></label>
            <input id="label" name="label" value="{{ old('label') }}" placeholder="9 AM - 12 noon" required>
            <span class="sub">Customers read this at checkout, so write it as you want it shown.</span>
        </p>
        <p>
            <label for="start_time">Starts <span class="req">*</span></label>
            <input id="start_time" name="start_time" type="time" value="{{ old('start_time') }}" required>
        </p>
        <p>
            <label for="end_time">Ends <span class="req">*</span></label>
            <input id="end_time" name="end_time" type="time" value="{{ old('end_time') }}" required>
        </p>
        <p>
            <label for="capacity">Capacity <span class="req">*</span></label>
            <input id="capacity" name="capacity" value="{{ old('capacity') }}" inputmode="numeric" required>
            <span class="sub">Orders per date. 0 stops new bookings without affecting orders already in it.</span>
        </p>
        <p>
            <label for="sort_order">Order shown</label>
            <input id="sort_order" name="sort_order" value="{{ old('sort_order', 0) }}" inputmode="numeric">
        </p>
        <p>
            <label><input type="checkbox" name="is_active" value="1" checked style="width:auto"> Open for booking</label>
        </p>
        <button type="submit" class="go">Add slot</button>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.slots.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\SlotsTable::HEADINGS"
        matched-on="Label"
    />

    <livewire:admin.delivery.slots-table />
</x-admin.layout>
