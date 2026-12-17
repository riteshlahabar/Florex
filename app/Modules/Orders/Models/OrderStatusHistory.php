<?php

declare(strict_types=1);

namespace Florex\Orders\Models;

use Florex\Orders\Enums\OrderActorType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per transition - this table is the customer tracking timeline. It has
 * no updated_at because history is written once and never edited.
 *
 * `from_status` and `to_status` stay plain strings: rows written before the
 * order and payment statuses were separated hold retired values (paid,
 * preparing, out_for_delivery, payment_failed, refunded) that no longer exist
 * on OrderStatus, and history is never rewritten.
 */
#[Table('order_status_history')]
#[Fillable(['order_id', 'from_status', 'to_status', 'note', 'changed_by', 'changed_by_type'])]
class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Says which id space `changed_by` belongs to - customers and
            // admins are separate tables, so the id alone is ambiguous.
            'changed_by_type' => OrderActorType::class,
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
