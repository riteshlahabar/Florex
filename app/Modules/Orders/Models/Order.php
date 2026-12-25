<?php

declare(strict_types=1);

namespace Florex\Orders\Models;

use App\Support\Casts\MoneyCast;
use Florex\Admin\Models\AdminUser;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\DeliveryStaff;
use Florex\Offers\Models\Coupon;
use Florex\Orders\Database\Factories\OrderFactory;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The recipient columns are a snapshot of the address as it was at placement:
 * editing or deleting that address later must not rewrite order history.
 */
#[Fillable([
    'order_number', 'user_id', 'status', 'payment_status', 'payment_method',
    'subtotal_paise', 'discount_paise', 'delivery_charge_paise', 'tax_paise', 'total_paise',
    'coupon_id', 'delivery_date', 'delivery_slot_id',
    'recipient_name', 'recipient_phone', 'house_number', 'street', 'pincode', 'area', 'landmark',
    'city', 'district', 'state', 'full_address',
    'special_instructions', 'placed_at',
])]
#[UseFactory(OrderFactory::class)]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'subtotal_paise' => MoneyCast::class,
            'discount_paise' => MoneyCast::class,
            'delivery_charge_paise' => MoneyCast::class,
            'tax_paise' => MoneyCast::class,
            'total_paise' => MoneyCast::class,
            'delivery_date' => 'date',
            'placed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'rejected_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'delivered_at' => 'datetime',
            'expired_at' => 'datetime',
            'cancellation_requested_at' => 'datetime',
        ];
    }

    /**
     * Paid orders nobody at FLOREX has started. The payment confirms an order
     * by itself; one paid before that was automatic still awaits confirmation.
     * An unpaid order is waiting for its customer, not for FLOREX.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeNewPaid(Builder $query): void
    {
        $query->whereIn('status', [OrderStatus::AwaitingConfirmation, OrderStatus::Confirmed])
            ->where('payment_status', PaymentStatus::Paid);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        // Each step knows its order without a query: its wording needs it.
        return $this->hasMany(OrderStatusHistory::class)->chaperone('order');
    }

    /**
     * For staff only: never load this for a customer page or an API resource.
     *
     * @return HasMany<OrderNote, $this>
     */
    public function internalNotes(): HasMany
    {
        return $this->hasMany(OrderNote::class);
    }

    /**
     * Each delivery attempt: proof, or why it failed. For staff only, as above.
     *
     * @return HasMany<DeliveryAttempt, $this>
     */
    public function deliveryAttempts(): HasMany
    {
        return $this->hasMany(DeliveryAttempt::class);
    }

    /**
     * Who had the order, change by change. For staff only, as above.
     *
     * @return HasMany<DeliveryAssignment, $this>
     */
    public function deliveryAssignments(): HasMany
    {
        return $this->hasMany(DeliveryAssignment::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<DeliverySlot, $this> */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(DeliverySlot::class, 'delivery_slot_id');
    }

    /**
     * Who has the order now. For staff only, as above.
     *
     * @return BelongsTo<DeliveryStaff, $this>
     */
    public function deliveryStaff(): BelongsTo
    {
        return $this->belongsTo(DeliveryStaff::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Staff, not a customer. Rule 5 is a FLOREX decision, so these columns hold
     * `admin_users` ids - pointing them at `users` resolves to whichever
     * customer happens to share the id, which is wrong without being empty.
     *
     * @return BelongsTo<AdminUser, $this>
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'confirmed_by');
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'rejected_by');
    }
}
