<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use App\Support\Admin\TableQuery;
use Florex\Catalog\Enums\StockLevel;
use Florex\Catalog\Repositories\Admin\StockAdminRepository;

/**
 * How many variants on sale are low or out of stock. Counted with the stock list's
 * own filters, so the dashboard and the list it links to agree.
 */
class CountStockAlertsAction
{
    public function __construct(private readonly StockAdminRepository $stock) {}

    /**
     * @return array{low: int, out: int}
     */
    public function handle(): array
    {
        return ['low' => $this->count(StockLevel::LowStock), 'out' => $this->count(StockLevel::OutOfStock)];
    }

    /**
     * The filters of the stock list that show the variants at a level.
     *
     * @return array{level: string, status: string}
     */
    public static function filters(StockLevel $level): array
    {
        return ['level' => $level->value, 'status' => 'active'];
    }

    private function count(StockLevel $level): int
    {
        return $this->stock->countForTable(new TableQuery(filters: self::filters($level)));
    }
}
