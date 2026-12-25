<?php

declare(strict_types=1);

namespace Florex\Payments\Models;

use App\Support\Casts\MoneyCast;
use Florex\Admin\Models\AdminUser;
use Florex\Payments\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'payment_id', 'razorpay_refund_id', 'method', 'amount_paise',
    'status', 'reason', 'processed_at', 'processed_by',
])]
class Refund extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_paise' => MoneyCast::class,
            'status' => RefundStatus::class,
            'processed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * The member of staff who asked for it. Null when a customer's cancellation
     * did, and on refunds from before 25-12-2026.
     *
     * @return BelongsTo<AdminUser, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'processed_by');
    }
}
