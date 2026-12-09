@php
    $canSeeOrders = auth('admin')->user()?->can('orders.view');
    $levelLabel = ['open' => 'open', 'near' => 'nearly full', 'full' => 'full', 'closed' => 'closed'];
    // Capacity state -> Cuba light badge, so the grid reads at a glance.
    $levelBadge = ['open' => 'badge-light-success', 'near' => 'badge-light-warning', 'full' => 'badge-light-danger', 'closed' => 'badge-light-secondary'];
@endphp

<x-admin.layout title="Delivery calendar" :breadcrumbs="['Delivery' => null, 'Calendar' => null]">
    <x-admin.card title="Delivery calendar">
        <x-slot:sub>
            Bookings against capacity for every open slot, per day. Amber means at least
            {{ $nearPercent }}% booked (setting <code>delivery.near_full_percent</code>).
            Shaded days are <a href="{{ route('admin.delivery.blackouts') }}">blacked out</a>.
        </x-slot:sub>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('admin.delivery.calendar', ['month' => $month->subMonthNoOverflow()->format('Y-m')]) }}" class="btn btn-outline-primary">&larr; {{ $month->subMonthNoOverflow()->format('M Y') }}</a>
                <strong>{{ $month->format('F Y') }}</strong>
                <a href="{{ route('admin.delivery.calendar', ['month' => $month->addMonthNoOverflow()->format('Y-m')]) }}" class="btn btn-outline-primary">{{ $month->addMonthNoOverflow()->format('M Y') }} &rarr;</a>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="badge badge-light-success">open</span>
                <span class="badge badge-light-warning">nearly full</span>
                <span class="badge badge-light-danger">full</span>
                <span class="badge badge-light-secondary">capacity 0</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="bg-primary">
                    <tr>@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)<th scope="col">{{ $weekday }}</th>@endforeach</tr>
                </thead>
                <tbody>
                @foreach ($weeks as $week)
                    <tr>
                        @foreach ($week as $cell)
                            @if ($cell === null)
                                <td></td>
                            @else
                                {{-- Past days fade, today is outlined, blacked-out days are shaded. --}}
                                <td @class(['align-top', 'opacity-50' => $cell['past'], 'border border-2 border-primary' => $cell['today'], 'bg-light' => $cell['blackout'] !== null])
                                    data-date="{{ \App\Support\Dates::date($cell['date']) }}">
                                    <span class="f-w-600">{{ $cell['date']->day }}</span>
                                    @if ($cell['blackout'] !== null)
                                        <small class="f-light d-block">No deliveries{{ $cell['blackout'] !== '' ? ': '.$cell['blackout'] : '' }}</small>
                                    @endif
                                    @foreach ($cell['slots'] as $slot)
                                        @php($level = $slot->level($nearPercent))
                                        <span class="badge {{ $levelBadge[$level] }} d-block text-start mt-1" title="{{ $slot->label }} - {{ $levelLabel[$level] }}">
                                            {{ $slot->label }}: {{ $slot->bookedCount }}/{{ $slot->capacity }}
                                        </span>
                                    @endforeach
                                    @if ($canSeeOrders)
                                        <a class="d-block small mt-1" href="{{ route('admin.orders.index', ['filters' => ['delivery' => $cell['date']->format('Y-m-d')]]) }}">Orders</a>
                                    @endif
                                    @if (! $cell['past'] && $cell['blackout'] === null)
                                        <form method="POST" action="{{ route('admin.delivery.blackouts.store') }}" class="mt-1">
                                            @csrf
                                            <input type="hidden" name="date" value="{{ \App\Support\Dates::date($cell['date']) }}">
                                            <button type="submit" class="btn btn-xs btn-outline-danger">Black out</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>
</x-admin.layout>
