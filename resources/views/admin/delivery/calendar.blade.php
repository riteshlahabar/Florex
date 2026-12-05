<x-admin.layout title="Delivery calendar">
    <style>
        .cal{width:100%;border-collapse:collapse;table-layout:fixed}
        .cal th{text-align:left}
        .cal td{vertical-align:top;height:112px;padding:6px;border:1px solid var(--line)}
        .cal .day{font-weight:600}
        .cal .past{opacity:.55}
        .cal .today{outline:2px solid var(--brand, #b4245c);outline-offset:-2px}
        .cal .blackout{background:repeating-linear-gradient(45deg,#f3f3f3,#f3f3f3 6px,#e9e9e9 6px,#e9e9e9 12px)}
        .cal .slot{display:block;font-size:12px;margin-top:2px;padding:1px 4px;border-radius:3px}
        .cal .slot.open{background:#e6f4ea}
        .cal .slot.near{background:#fff4d6}
        .cal .slot.full{background:#fde2e1}
        .cal .slot.closed{background:#eee;color:#777}
        .cal form{margin-top:4px}
        .cal button{font-size:11px;padding:2px 6px}
        .legend .slot{display:inline-block;margin-right:8px}
    </style>

    @php
        $canSeeOrders = auth('admin')->user()?->can('orders.view');
        $levelLabel = ['open' => 'open', 'near' => 'nearly full', 'full' => 'full', 'closed' => 'closed'];
    @endphp

    <h1>Delivery calendar</h1>
    <p class="sub">
        Bookings against capacity for every open slot, per day. Amber means at least
        {{ $nearPercent }}% booked (setting <span class="mono">delivery.near_full_percent</span>).
        Striped days are <a href="{{ route('admin.delivery.blackouts') }}">blacked out</a>.
    </p>

    <p>
        <a href="{{ route('admin.delivery.calendar', ['month' => $month->subMonthNoOverflow()->format('Y-m')]) }}" class="btn">&larr; {{ $month->subMonthNoOverflow()->format('M Y') }}</a>
        <strong style="margin:0 12px">{{ $month->format('F Y') }}</strong>
        <a href="{{ route('admin.delivery.calendar', ['month' => $month->addMonthNoOverflow()->format('Y-m')]) }}" class="btn">{{ $month->addMonthNoOverflow()->format('M Y') }} &rarr;</a>
    </p>

    <p class="legend sub">
        <span class="cal"><span class="slot open">open</span><span class="slot near">nearly full</span><span class="slot full">full</span><span class="slot closed">capacity 0</span></span>
    </p>

    <table class="cal">
        <thead><tr>@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)<th>{{ $weekday }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($weeks as $week)
            <tr>
                @foreach ($week as $cell)
                    @if ($cell === null)
                        <td></td>
                    @else
                        <td @class(['past' => $cell['past'], 'today' => $cell['today'], 'blackout' => $cell['blackout'] !== null])
                            data-date="{{ \App\Support\Dates::date($cell['date']) }}">
                            <span class="day">{{ $cell['date']->day }}</span>
                            @if ($cell['blackout'] !== null)
                                <span class="sub">No deliveries{{ $cell['blackout'] !== '' ? ': '.$cell['blackout'] : '' }}</span>
                            @endif
                            @foreach ($cell['slots'] as $slot)
                                @php($level = $slot->level($nearPercent))
                                <span class="slot {{ $level }}" title="{{ $slot->label }} - {{ $levelLabel[$level] }}">
                                    {{ $slot->label }}: {{ $slot->bookedCount }}/{{ $slot->capacity }}
                                </span>
                            @endforeach
                            @if ($canSeeOrders)
                                <a class="sub" href="{{ route('admin.orders.index', ['filters' => ['delivery' => $cell['date']->format('Y-m-d')]]) }}">Orders</a>
                            @endif
                            @if (! $cell['past'] && $cell['blackout'] === null)
                                <form method="POST" action="{{ route('admin.delivery.blackouts.store') }}">
                                    @csrf
                                    <input type="hidden" name="date" value="{{ \App\Support\Dates::date($cell['date']) }}">
                                    <button type="submit" class="no">Black out</button>
                                </form>
                            @endif
                        </td>
                    @endif
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</x-admin.layout>
