<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Admin\Reports\ReportPeriod;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Support\SaleRule;

/**
 * The orders placed in some days that count as sales, and what they took. Real
 * sales unless the test ones are asked for; never both together.
 */
class SummariseSalesAction
{
    public function __construct(private readonly OrderRepository $orders) {}

    /**
     * @return array{count: int, total_paise: int}
     */
    public function handle(ReportPeriod $period, string $kind = SaleRule::REAL): array
    {
        return $this->orders->salesIn($period, $kind);
    }
}
