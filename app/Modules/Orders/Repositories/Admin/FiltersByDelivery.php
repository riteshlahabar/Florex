<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories\Admin;

use App\Support\Admin\TableQuery;
use App\Support\Dates;
use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * The delivery date, slot and PIN code filters, shared by the orders list and
 * the deliveries screen. What cannot be read is ignored, so the list does not
 * empty while somebody is typing.
 */
trait FiltersByDelivery
{
    /**
     * @param  Builder<Order>  $builder
     */
    private function filterByDelivery(Builder $builder, TableQuery $query): void
    {
        $from = $this->date($query, 'delivery_from');
        if ($from !== null) {
            $builder->whereDate('delivery_date', '>=', $from);
        }

        $to = $this->date($query, 'delivery_to');
        if ($to !== null) {
            $builder->whereDate('delivery_date', '<=', $to);
        }

        $slot = $this->digits($query, 'slot');
        if ($slot !== null) {
            $builder->where('delivery_slot_id', (int) $slot);
        }

        $pincode = $this->digits($query, 'pincode');
        if ($pincode !== null && strlen($pincode) === 6) {
            $builder->where('pincode', $pincode);
        }
    }

    /**
     * A dd-mm-yyyy filter as yyyy-mm-dd; null while half-typed or not a date.
     */
    private function date(TableQuery $query, string $key): ?string
    {
        $typed = $query->filter($key);

        try {
            return is_string($typed) ? Dates::parseDate(trim($typed))->format('Y-m-d') : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function digits(TableQuery $query, string $key): ?string
    {
        $typed = $query->filter($key);
        $typed = is_scalar($typed) ? trim((string) $typed) : '';

        return ctype_digit($typed) ? $typed : null;
    }
}
