<tr wire:key="coupon-{{ $row->id }}">
    <td>
        <a href="{{ route('admin.offers.coupons.edit', $row) }}" class="font-monospace f-w-500">{{ $row->code }}</a>
        @if ($row->description)<br><small class="f-light">{{ $row->description }}</small>@endif
    </td>
    <td>
        @if ($row->type === \Florex\Offers\Enums\CouponType::Percent)
            {{ $row->value }}% off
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
        <x-admin.row-toggle :action="route('admin.offers.coupons.toggle', $row)" id="coupon-active-{{ $row->id }}" :active="$row->is_active" :name="$row->code" />
        @if ($row->ends_at !== null && $row->ends_at->isPast())
            <span class="badge badge-light-danger">Expired</span>
        @endif
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.offers.coupons.edit', $row)" :name="$row->code" />
            <x-admin.row-delete :action="route('admin.offers.coupons.destroy', $row)" :name="$row->code" />
        </div>
    </td>
</tr>
