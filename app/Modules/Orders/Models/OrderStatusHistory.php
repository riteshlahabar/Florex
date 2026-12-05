<?php

declare(strict_types=1);

namespace Florex\Orders\Models;

use Florex\Admin\Models\AdminUser;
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

    /**
     * Who made this transition, resolved through `changed_by_type`.
     *
     * There is deliberately **no `changedBy()` relation**. `changed_by` holds a
     * customer id on a self-cancellation and an `admin_users` id on a
     * confirmation, so any single `belongsTo` is wrong half the time - and
     * wrong by resolving to a real person from the other table, not by coming
     * back empty. A relation is the wrong shape for a column with two id
     * spaces; this method is the only correct way to read it.
     *
     * Returns null for a system transition (a payment webhook, a scheduled
     * job), which has no actor at all.
     *
     * Note for callers: this is a per-row lookup, so it cannot be eager-loaded.
     * That is a feature on the customer-facing timeline, which must not name
     * staff anyway - see OrderStatusHistoryRepository::timeline().
     */
    public function actor(): User|AdminUser|null
    {
        if ($this->changed_by === null) {
            return null;
        }

        return match ($this->changed_by_type) {
            OrderActorType::Customer => User::query()->find($this->changed_by),
            OrderActorType::Admin => AdminUser::query()->find($this->changed_by),
            // System, or a row written before the discriminator existed: no
            // identity can be asserted, so none is guessed.
            default => null,
        };
    }
}
