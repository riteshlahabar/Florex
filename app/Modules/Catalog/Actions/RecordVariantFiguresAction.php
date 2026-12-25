<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Admin\Actions\RecordAuditAction;
use Florex\Admin\Data\AuditEntry;
use Florex\Admin\Enums\AuditType;
use Florex\Catalog\Data\VariantFigures;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * Puts a price, MRP or stock number staff typed in the change log.
 *
 * Only staff's own edits come here. Stock that an order takes or gives back
 * (Reserve, Deduct, Release and RestockVariantStock) is not an edit and is not
 * logged: stock movements, scope point 14, record those.
 */
final class RecordVariantFiguresAction
{
    public function __construct(private readonly RecordAuditAction $record) {}

    /**
     * @param  array<int, array{0: ProductVariant, 1: VariantFigures, 2: VariantFigures}>  $changes  variant, before, after
     */
    public function handle(Product $product, array $changes): void
    {
        $entries = [];

        foreach ($changes as [$variant, $before, $after]) {
            $record = "{$product->name} - {$variant->name} ({$variant->sku})";

            $entries[] = AuditEntry::change(AuditType::Price, $variant->id, $record, 'Price', $before->price, $after->price);
            $entries[] = AuditEntry::change(AuditType::Price, $variant->id, $record, 'MRP', $before->mrp, $after->mrp);
            $entries[] = AuditEntry::change(AuditType::Stock, $variant->id, $record, 'Stock', $before->stock, $after->stock);
        }

        $this->record->handle($entries);
    }
}
