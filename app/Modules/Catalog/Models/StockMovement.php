<?php

declare(strict_types=1);

namespace Florex\Catalog\Models;

use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One line of a variant's stock history. Written by MoveStockAction, and never
 * changed or removed afterwards.
 */
#[Fillable([
    'product_variant_id', 'sku', 'type', 'stock_change', 'reserved_change', 'stock_after', 'reserved_after',
    'reason', 'remarks', 'order_number', 'admin_user_id', 'created_at',
])]
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('The stock history is append-only.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'stock_change' => 'integer',
            'reserved_change' => 'integer',
            'stock_after' => 'integer',
            'reserved_after' => 'integer',
        ];
    }

    /** @return BelongsTo<AdminUser, $this> */
    public function adminUser(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class);
    }
}
