<tr>
    <td>
        <a href="{{ route('admin.offers.coupons.edit', $row) }}" class="mono">{{ $row->code }}</a>
        @if ($row->description)<br><span class="sub">{{ $row->description }}</span>@endif
    </td>
    <td>
        @if ($row->type === \Florex\Offers\Enums\CouponType::Percent)
            {{ $row->value }}% off
            @if ($row->max_discount_paise)<br><span class="sub">up to {{ $row->max_discount_paise->format() }}</span>@endif
        @else
            {{ \App\Support\Money::fromPaise($row->value)->format() }} off
        @endif
    </td>
    <td style="text-align:right">{{ $row->min_order_paise?->format() ?? '—' }}</td>
    <td style="text-align:right">
        {{ $row->redemptions_count }}@if ($row->usage_limit) / {{ $row->usage_limit }}@endif
    </td>
    <td>
        {{ \App\Support\Dates::dateTime($row->starts_at) ?? 'Now' }}
        &ndash; {{ \App\Support\Dates::dateTime($row->ends_at) ?? 'no end' }}
    </td>
    <td>
        @if ($row->ends_at !== null && $row->ends_at->isPast())
            <span class="pill off">Expired</span>
        @else
            <span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'Usable' : 'Switched off' }}</span>
        @endif
    </td>
    <td>
        <a href="{{ route('admin.offers.coupons.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.offers.coupons.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">{{ $row->is_active ? 'Switch off' : 'Switch on' }}</button>
        </form>
    </td>
</tr>
