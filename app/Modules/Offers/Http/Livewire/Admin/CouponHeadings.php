<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Livewire\Admin;

/**
 * The coupon export's columns - also the import's, so the two cannot drift.
 */
final class CouponHeadings
{
    /** @var array<int, string> */
    public const ALL = [
        'Code', 'Description', 'Type', 'Value (percent or INR)', 'Min order (INR)',
        'Usage limit', 'Per customer', 'Used', 'Starts', 'Ends', 'Status',
        'Applies to', 'Products (SKUs)', 'Category ids', 'Customer group', 'Combine with offer prices',
    ];
}
