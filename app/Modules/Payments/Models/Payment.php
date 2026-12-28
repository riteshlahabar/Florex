<?php

declare(strict_types=1);

namespace Florex\Payments\Models;

use App\Support\Casts\MoneyCast;
use Florex\Orders\Models\Order;
use Florex\Payments\Database\Factories\PaymentFactory;
use Florex\Payments\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * verified_at is the only proof of payment: null means not paid, whatever a
 * client claimed.
 */
#[Fillable([
    'order_id', 'razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature',
    'amount_paise', 'status', 'method', 'raw_payload', 'verified_at',
])]
#[UseFactory(PaymentFactory::class)]
class Payment extends Model
{
    /** Cash collected on an order placed before COD was removed. Read only. */
    public const METHOD_CASH = 'cash';

    /** Recorded by RAZORPAY_BYPASS: no money was taken (D23). */
    public const METHOD_TEST = 'test';

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * Kept for disputes. No screen, export or answer shows them.
     *
     * @var list<string>
     */
    protected $hidden = ['razorpay_signature', 'raw_payload'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_paise' => MoneyCast::class,
            'status' => PaymentStatus::class,
            'raw_payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function isTest(): bool
    {
        return $this->method === self::METHOD_TEST;
    }

    public function isCash(): bool
    {
        return $this->method === self::METHOD_CASH;
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
