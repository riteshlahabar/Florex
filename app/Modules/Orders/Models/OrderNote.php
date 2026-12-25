<?php

declare(strict_types=1);

namespace Florex\Orders\Models;

use Florex\Admin\Models\AdminUser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A note between staff. Never shown to the customer, on the website or through
 * the API. Written once and not edited, so there is no updated_at.
 */
#[Fillable(['order_id', 'admin_user_id', 'body'])]
class OrderNote extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'admin_user_id');
    }
}
