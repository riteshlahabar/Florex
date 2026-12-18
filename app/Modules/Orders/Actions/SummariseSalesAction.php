<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use DateTimeInterface;
use Florex\Orders\Repositories\OrderRepository;

/**
 * The orders placed in a window that count as sales, and what they took.
 */
class SummariseSalesAction
{
    public function __construct(private readonly OrderRepository $orders) {}

    /**
     * @return array{count: int, total_paise: int}
     */
    public function handle(DateTimeInterface $from, DateTimeInterface $to): array
    {
        return $this->orders->salesBetween($from, $to);
    }
}
