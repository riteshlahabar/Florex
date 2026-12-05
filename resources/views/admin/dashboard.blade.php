<x-admin.layout title="FLOREX admin">
    <h1>Dashboard</h1>
    <p class="sub">Today at FLOREX, {{ \App\Support\Dates::date(\App\Support\Dates::today()) }}.</p>

    <div class="row" style="gap:16px;flex-wrap:wrap;margin-bottom:24px">
        @isset($awaitingConfirmation)
            {{-- Rule 5: paid customers waiting on a human. --}}
            <a class="card stat" href="{{ route('admin.orders.queue') }}" style="min-width:200px">
                <span class="sub">Orders awaiting confirmation</span><br>
                <strong style="font-size:28px">{{ $awaitingConfirmation }}</strong>
            </a>
            <div class="card stat" style="min-width:200px">
                <span class="sub">Orders today</span><br>
                <strong style="font-size:28px">{{ $today['count'] }}</strong><br>
                <span class="sub">{{ \App\Support\Money::fromPaise($today['total_paise'])->format() }}</span>
            </div>
            <div class="card stat" style="min-width:200px">
                <span class="sub">Last 30 days</span><br>
                <strong style="font-size:28px">{{ \App\Support\Money::fromPaise($last30['total_paise'])->format() }}</strong><br>
                <span class="sub">{{ $last30['count'] }} {{ \Illuminate\Support\Str::plural('order', $last30['count']) }}</span>
            </div>
        @endisset
        @isset($pendingReviews)
            <a class="card stat" href="{{ route('admin.reviews.queue') }}" style="min-width:200px">
                <span class="sub">Reviews waiting</span><br>
                <strong style="font-size:28px">{{ $pendingReviews }}</strong>
            </a>
        @endisset
        @isset($newEnquiries)
            <a class="card stat" href="{{ route('admin.customers.messages.index', ['filters' => ['state' => 'new']]) }}" style="min-width:200px">
                <span class="sub">New messages</span><br>
                <strong style="font-size:28px">{{ $newEnquiries }}</strong>
            </a>
        @endisset
    </div>

    @isset($outlook)
        <h2>Next three delivery days</h2>
        <p class="sub">Booked against capacity. <a href="{{ route('admin.delivery.calendar') }}">Open the calendar</a>.</p>
        <table>
            <thead>
                <tr><th>Slot</th>@foreach ($outlook as $day)<th>{{ \App\Support\Dates::date($day['date']) }} <span class="sub">{{ $day['date']->format('D') }}</span></th>@endforeach</tr>
            </thead>
            <tbody>
            @forelse ($outlook[0]['slots'] ?? [] as $index => $first)
                <tr>
                    <td>{{ $first->label }}</td>
                    @foreach ($outlook as $day)
                        @php($slot = $day['slots'][$index])
                        <td>
                            @if ($day['blackout'])
                                <span class="sub">No deliveries</span>
                            @else
                                {{ $slot->bookedCount }} / {{ $slot->capacity }}
                                @if ($slot->level($nearPercent) === 'full')
                                    <span class="pill off">Full</span>
                                @elseif ($slot->level($nearPercent) === 'near')
                                    <span class="pill">Nearly full</span>
                                @endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="4">No open slots. Until one is open, nobody can check out.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endisset
</x-admin.layout>
