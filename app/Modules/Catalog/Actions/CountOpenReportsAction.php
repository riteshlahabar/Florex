<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Repositories\ContentReportRepository;

/**
 * How many customer reports wait for staff; read by the sidebar badge.
 */
class CountOpenReportsAction
{
    public function __construct(private readonly ContentReportRepository $reports) {}

    public function handle(): int
    {
        return $this->reports->openCount();
    }
}
