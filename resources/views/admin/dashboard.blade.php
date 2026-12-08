<x-admin.layout title="FLOREX admin">
    <h1>Dashboard</h1>
    <p class="sub">Today at FLOREX, {{ \App\Support\Dates::date(\App\Support\Dates::today()) }}.</p>

    {{--
     | Cuba's own widget shape, in this panel's vocabulary: `.card` is the
     | surface (the panel restates it in _florex.scss, so it already carries
     | the padding, radius and shadow - a nested `.card-body` would pad it
     | twice), laid out with Bootstrap's flex utilities and tinted with Cuba's
     | `bg-light-*` / `txt-*` pairs. Every class here ships with the template;
     | none was written for this screen, so the cards follow a theme change.
     |
     | Icons are ids in Cuba's sprite, the same source the sidebar reads, so a
     | card and its menu item carry the same mark. The tint is decoration: the
     | label and the figure carry the meaning on their own.
     --}}
    <div class="cards">
        @isset($awaitingConfirmation)
            {{-- Rule 5: paid customers waiting on a human. --}}
            <a class="card d-flex align-items-center gap-3" href="{{ route('admin.orders.queue') }}">
                <div class="flex-shrink-0 bg-light-primary txt-primary rounded p-2">
                    <svg class="stroke-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-task') }}"></use></svg>
                </div>
                <div class="flex-grow-1">
                    <span class="f-light f-w-500">Orders awaiting confirmation</span>
                    <h4 class="mb-0">{{ $awaitingConfirmation }}</h4>
                </div>
            </a>
            <div class="card d-flex align-items-center gap-3">
                <div class="flex-shrink-0 bg-light-info txt-info rounded p-2">
                    <svg class="stroke-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-ecommerce') }}"></use></svg>
                </div>
                <div class="flex-grow-1">
                    <span class="f-light f-w-500">Orders today</span>
                    <h4 class="mb-0">{{ $today['count'] }}</h4>
                    <span class="f-light">{{ \App\Support\Money::fromPaise($today['total_paise'])->format() }}</span>
                </div>
            </div>
            <div class="card d-flex align-items-center gap-3">
                <div class="flex-shrink-0 bg-light-success txt-success rounded p-2">
                    <svg class="stroke-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-charts') }}"></use></svg>
                </div>
                <div class="flex-grow-1">
                    <span class="f-light f-w-500">Last 30 days</span>
                    <h4 class="mb-0">{{ \App\Support\Money::fromPaise($last30['total_paise'])->format() }}</h4>
                    <span class="f-light">{{ $last30['count'] }} {{ \Illuminate\Support\Str::plural('order', $last30['count']) }}</span>
                </div>
            </div>
        @endisset
        @isset($pendingReviews)
            <a class="card d-flex align-items-center gap-3" href="{{ route('admin.reviews.queue') }}">
                <div class="flex-shrink-0 bg-light-warning txt-warning rounded p-2">
                    <svg class="stroke-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-bookmark') }}"></use></svg>
                </div>
                <div class="flex-grow-1">
                    <span class="f-light f-w-500">Reviews waiting</span>
                    <h4 class="mb-0">{{ $pendingReviews }}</h4>
                </div>
            </a>
        @endisset
        @isset($newEnquiries)
            <a class="card d-flex align-items-center gap-3" href="{{ route('admin.customers.messages.index', ['filters' => ['state' => 'new']]) }}">
                <div class="flex-shrink-0 bg-light-secondary txt-secondary rounded p-2">
                    <svg class="stroke-icon" aria-hidden="true"><use href="{{ asset('admin/cuba/svg/icon-sprite.svg#stroke-email') }}"></use></svg>
                </div>
                <div class="flex-grow-1">
                    <span class="f-light f-w-500">New messages</span>
                    <h4 class="mb-0">{{ $newEnquiries }}</h4>
                </div>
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
