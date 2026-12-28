<?php

declare(strict_types=1);

namespace Florex\Offers\Models;

use App\Support\Casts\MoneyCast;
use Florex\Customers\Enums\CustomerType;
use Florex\Offers\Database\Factories\CouponFactory;
use Florex\Offers\Enums\CouponScope;
use Florex\Offers\Enums\CouponType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * value is percent points for a Percent coupon and paise for a Fixed one.
 * Usage counts are derived from redemptions, never from a counter column.
 */
#[Fillable([
    'code', 'description', 'type', 'value', 'min_order_paise',
    'applies_to', 'scope_config', 'customer_type', 'combines_with_offers',
    'usage_limit', 'per_user_limit', 'starts_at', 'ends_at', 'is_active', 'is_draft',
])]
#[UseFactory(CouponFactory::class)]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'integer',
            'min_order_paise' => MoneyCast::class,
            'applies_to' => CouponScope::class,
            'scope_config' => 'array',
            'customer_type' => CustomerType::class,
            'combines_with_offers' => 'boolean',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'is_draft' => 'boolean',
        ];
    }

    /** Switched on and finished; its dates and limits are checked separately. */
    public function isUsable(): bool
    {
        return $this->is_active && ! $this->is_draft;
    }

    /** @return HasMany<CouponRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }
}
