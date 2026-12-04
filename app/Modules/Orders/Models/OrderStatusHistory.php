<?php

declare(strict_types=1);

namespace Florex\Orders\Models;

use Florex\Customers\Models\User;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per transition - this table is the customer tracking timeline. It has
 * no updated_at because history is written once and never edited.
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
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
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

    /** @return BelongsTo<User, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
