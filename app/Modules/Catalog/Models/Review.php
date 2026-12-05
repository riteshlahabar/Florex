<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Enums\ReviewStatus;
use Florex\Customers\Models\User;
use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Only what a customer may legitimately submit is mass assignable. `is_verified`,
 * `status`, `approved_at` and `approved_by` are decided by the server - the
 * verified badge comes from a delivered order and the status from a moderator -
 * so they are deliberately absent, and ReviewRepository writes them explicitly.
 */
#[Fillable(['product_id', 'user_id', 'order_id', 'rating', 'body'])]
class Review extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_verified' => 'boolean',
            'status' => ReviewStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The moderator who published it - staff, so `admin_users`. Pointing this
     * at `users` resolved to whichever customer shared the id, which would have
     * credited a review's approval to a random shopper.
     *
     * @return BelongsTo<AdminUser, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'approved_by');
    }
}
