{{--
    Dashboard welcome banner: greeting by IST hour, today's date, and the one
    number that needs a human (rule 5) as the call to action. Cuba card on the
    brand gradient (.florex-greeting in _florex.scss).
--}}
@php
    $admin = auth('admin')->user();
    $hour = now('Asia/Kolkata')->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    // First real name word: skips a title such as "Dr." or "Mrs.".
    $firstName = collect(explode(' ', trim((string) $admin->name)))
        ->first(fn (string $part): bool => $part !== '' && ! str_ends_with($part, '.')) ?? $admin->name;
@endphp

<div class="card florex-greeting overflow-hidden h-100">
    <div class="card-body d-flex flex-column justify-content-between">
        <div>
            <span class="badge florex-greeting-date">{{ \App\Support\Dates::date(\App\Support\Dates::today()) }} &middot; {{ now('Asia/Kolkata')->format('l') }}</span>
            <h3 class="mt-3 mb-2 text-white">{{ $greeting }}, {{ $firstName }}</h3>
            @isset($awaitingConfirmation)
                @if ($awaitingConfirmation > 0)
                    <p class="mb-0 text-white opacity-75">
                        {{ $awaitingConfirmation }} paid {{ \Illuminate\Support\Str::plural('order', $awaitingConfirmation) }}
                        {{ $awaitingConfirmation === 1 ? 'is' : 'are' }} waiting for you to confirm stock.
                    </p>
                @else
                    <p class="mb-0 text-white opacity-75">Every paid order has been confirmed. Nothing is waiting on you.</p>
                @endif
            @else
                <p class="mb-0 text-white opacity-75">Here is what is happening at {{ setting('brand.name') ?: 'FLOREX' }} today.</p>
            @endisset
        </div>

        <div class="d-flex flex-wrap gap-2 mt-4">
            @isset($awaitingConfirmation)
                <a href="{{ route('admin.orders.queue') }}" class="btn florex-greeting-btn">
                    <i data-feather="check-square" class="me-1"></i> Confirmation queue
                </a>
            @endisset
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn florex-greeting-btn-outline">
                <i data-feather="external-link" class="me-1"></i> View storefront
            </a>
        </div>

        <i data-feather="sun" class="florex-greeting-art" aria-hidden="true"></i>
    </div>
</div>
