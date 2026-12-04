<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Allocates from the single counter row inside the placement transaction. An
 * auto-increment id would burn a value on every rolled-back attempt and leave
 * gaps in the customer-visible FX series.
 */
class OrderNumberRepository
{
    private const TABLE = 'order_number_sequence';

    /**
     * Must be called inside a transaction: the row lock is what serialises two
     * simultaneous placements onto consecutive numbers.
     */
    public function allocate(): int
    {
        $row = DB::table(self::TABLE)->lockForUpdate()->first();

        if ($row === null) {
            throw new RuntimeException('The order number sequence row is missing.');
        }

        $next = (int) $row->next_value;

        DB::table(self::TABLE)->where('id', $row->id)->update(['next_value' => $next + 1]);

        return $next;
    }
}
