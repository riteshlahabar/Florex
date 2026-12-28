<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use App\Support\Admin\Concerns\ReadsFilters;
use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;

/**
 * Adds to the stock history and reads one variant's lines back. Nothing here
 * changes a line.
 *
 * @extends SimpleTableSource<StockMovement>
 */
class StockMovementRepository extends SimpleTableSource
{
    use ReadsFilters;

    private const int ROWS_PER_INSERT = 200;

    /** No variant until forVariant() names one, so the list is then empty. */
    private int $variantId = 0;

    public function forVariant(int $variantId): self
    {
        $source = clone $this;
        $source->variantId = $variantId;

        return $source;
    }

    /**
     * One insert for all of them: an order with ten lines adds one statement.
     *
     * @param  array<int, array<string, int|string|null>>  $rows  each with the same keys
     */
    public function add(array $rows): void
    {
        $now = now();

        foreach (array_chunk($rows, self::ROWS_PER_INSERT) as $chunk) {
            StockMovement::query()->insert(array_map(
                fn (array $row): array => [...$row, 'created_at' => $now],
                $chunk,
            ));
        }
    }

    protected function model(): string
    {
        return StockMovement::class;
    }

    protected function searchColumns(): array
    {
        return ['order_number', 'reason', 'remarks'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('id');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->where('product_variant_id', $this->variantId)
            // As a column, so the list can be sorted by it.
            ->withAggregate('adminUser as admin_name', 'name');

        $type = StockMovementType::tryFrom($this->textFilter($query, 'type'));
        if ($type !== null) {
            $builder->where('type', $type);
        }

        $this->filterBetweenDates($builder, $query, 'created_at');
    }
}
