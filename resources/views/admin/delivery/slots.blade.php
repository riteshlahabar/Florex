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

    <table>
        <thead>
            <tr>
                <th>Label</th>
                <th>Window</th>
                <th>Capacity</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($slots as $slot)
            <tr>
                <td><strong>{{ $slot->label }}</strong></td>
                <td><span class="sub">{{ $slot->start_time }} &ndash; {{ $slot->end_time }}</span></td>
                <td>
                    <form method="POST" action="{{ route('admin.delivery.slots.update', $slot) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        {{-- The other fields are resent unchanged, so a capacity
                             edit cannot blank the label or the window. --}}
                        <input type="hidden" name="label" value="{{ $slot->label }}">
                        <input type="hidden" name="start_time" value="{{ \Illuminate\Support\Str::substr($slot->start_time, 0, 5) }}">
                        <input type="hidden" name="end_time" value="{{ \Illuminate\Support\Str::substr($slot->end_time, 0, 5) }}">
                        <input type="hidden" name="sort_order" value="{{ $slot->sort_order }}">
                        <input name="capacity" value="{{ $slot->capacity }}" inputmode="numeric" style="width:80px">
                        <button type="submit">Save</button>
                    </form>
                </td>
                <td>{{ $slot->is_active ? 'Open' : 'Closed' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.delivery.slots.toggle', $slot) }}" class="inline">
                        @csrf
                        <button type="submit" class="{{ $slot->is_active ? 'no' : 'go' }}">
                            {{ $slot->is_active ? 'Close' : 'Reopen' }}
                        </button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    No slots yet. <strong>Until one is open, no delivery date can be offered
                    and nobody can check out.</strong>
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</x-admin.layout>
