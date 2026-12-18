<tr>
    <td>
        <a href="{{ route('admin.offers.coupons.edit', $row) }}" class="font-monospace f-w-500">{{ $row->code }}</a>
        @if ($row->description)<br><small class="f-light">{{ $row->description }}</small>@endif
    </td>
    <td>
        @if ($row->type === \Florex\Offers\Enums\CouponType::Percent)
            {{ $row->value }}% off
            @if ($row->max_discount_paise)<br><small class="f-light">up to {{ $row->max_discount_paise->format() }}</small>@endif
        @else
            {{ \App\Support\Money::fromPaise($row->value)->format() }} off
        @endif
    </td>
    <td class="text-end">{{ $row->min_order_paise?->format() ?? '—' }}</td>
    <td class="text-end">
        {{ $row->redemptions_count }}@if ($row->usage_limit) / {{ $row->usage_limit }}@endif
    </td>
    <td>
        {{ \App\Support\Dates::dateTime($row->starts_at) ?? 'Now' }}
        &ndash; {{ \App\Support\Dates::dateTime($row->ends_at) ?? 'no end' }}
    </td>
    <td>
        @if ($row->ends_at !== null && $row->ends_at->isPast())
            <span class="badge badge-light-danger">Expired</span>
        @else
            <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'Usable' : 'Switched off' }}</span>
        @endif
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.offers.coupons.edit', $row)" :name="$row->code" />
            <form method="POST" action="{{ route('admin.offers.coupons.toggle', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_active ? 'Switch off' : 'Switch on' }}</button>
            </form>
        </div>
    </td>
</tr>
