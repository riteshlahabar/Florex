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
        @if ($row->applies_to !== \Florex\Offers\Enums\CouponScope::All)<br><small class="f-light">{{ $row->applies_to->label() }}</small>@endif
        @if ($row->customer_type !== null)<br><small class="f-light">{{ $row->customer_type->label() }} customers</small>@endif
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
        <x-admin.row-toggle :action="route('admin.offers.coupons.toggle', $row)" id="coupon-active-{{ $row->id }}" :active="$row->isUsable()" :name="$row->code" />
        @if ($row->is_draft)
            <span class="badge badge-light-secondary">Draft</span>
        @endif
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
