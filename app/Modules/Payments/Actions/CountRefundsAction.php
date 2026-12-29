<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use App\Support\Admin\TableQuery;
use Florex\Payments\Repositories\Admin\PaymentAdminRepository;

/**
 * How many payments have a refund on its way, and how many still need somebody to
 * ask for one. Counted with the payments list's own filter, so the dashboard and
 * the list it links to agree.
 */
class CountRefundsAction
{
    public function __construct(private readonly PaymentAdminRepository $payments) {}

    /**
     * @return array{pending: int, due: int}
     */
    public function handle(): array
    {
        return [
            'pending' => $this->count(PaymentAdminRepository::REFUND_PENDING),
            'due' => $this->count(PaymentAdminRepository::REFUND_DUE),
        ];
    }

    private function count(string $refund): int
    {
        return $this->payments->countForTable(new TableQuery(filters: ['refund' => $refund]));
    }
}
