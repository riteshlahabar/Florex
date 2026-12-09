{{--
    One delivery day on the dashboard: a Cuba card listing each slot's bookings
    against capacity as a progress bar, coloured by the near-full threshold.
    Handed: $day (['date', 'blackout', 'slots']), $nearPercent, $position (0 = first day).
--}}
@php
    $isToday = $day['date']->isSameDay(\App\Support\Dates::today());
@endphp

<div class="card h-100">
    <div class="card-header pb-0 border-0">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-1">{{ $day['date']->format('l') }}</h5>
                <span class="f-light">{{ \App\Support\Dates::date($day['date']) }}</span>
            </div>
            @if ($day['blackout'])
                <span class="badge badge-light-secondary">Closed</span>
            @elseif ($isToday)
                <span class="badge badge-light-primary">Today</span>
            @elseif ($position === 0)
                <span class="badge badge-light-primary">Next</span>
            @endif
        </div>
    </div>
    <div class="card-body">
        @if ($day['blackout'])
            <div class="text-center py-4">
                <i data-feather="slash" class="f-light mb-2"></i>
                <p class="f-light mb-0">No deliveries</p>
            </div>
        @else
            @forelse ($day['slots'] as $slot)
                @php
                    $level = $slot->level($nearPercent);
                    $percent = $slot->capacity > 0 ? min(100, (int) round($slot->bookedCount / $slot->capacity * 100)) : 100;
                    $tone = $level === 'full' ? 'danger' : ($level === 'near' ? 'warning' : 'success');
                @endphp
                <div @class(['mb-3' => ! $loop->last])>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="f-w-500">{{ $slot->label }}</span>
                        <span>
                            @if ($level === 'full')
                                <span class="badge badge-light-danger me-1">Full</span>
                            @elseif ($level === 'near')
                                <span class="badge badge-light-warning me-1">Nearly full</span>
                            @endif
                            <span class="f-light">{{ $slot->bookedCount }} / {{ $slot->capacity }}</span>
                        </span>
                    </div>
                    <div class="progress" style="height: 6px" role="progressbar" aria-label="{{ $slot->label }} booked"
                         aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-{{ $tone }}" style="width: {{ $percent }}%"></div>
                    </div>
                </div>
            @empty
                <p class="f-light text-center py-4 mb-0">No open slots. Until one is open, nobody can check out.</p>
            @endforelse
        @endif
    </div>
</div>
