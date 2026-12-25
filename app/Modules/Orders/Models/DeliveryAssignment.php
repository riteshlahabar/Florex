<?php

declare(strict_types=1);

namespace Florex\Orders\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Delivery\Models\DeliveryStaff;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change of who delivers an order: from whom, to whom, and which member of
 * staff made it. Staff only. Written once and never edited.
 */
#[Fillable(['order_id', 'from_staff_id', 'to_staff_id', 'assigned_by'])]
class DeliveryAssignment extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<DeliveryStaff, $this> */
    public function fromStaff(): BelongsTo
    {
        return $this->belongsTo(DeliveryStaff::class, 'from_staff_id');
    }

    /** @return BelongsTo<DeliveryStaff, $this> */
    public function toStaff(): BelongsTo
    {
        return $this->belongsTo(DeliveryStaff::class, 'to_staff_id');
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'assigned_by');
    }
}
