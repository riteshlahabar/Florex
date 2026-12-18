<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Exceptions\TooManyOpenOrdersException;
use Florex\Orders\Repositories\OrderRepository;

/**
 * How many unsettled orders (awaiting confirmation, payment pending) one
 * customer may hold at once. Admin setting `orders.max_open_per_customer`,
 * default 3; 0 switches the cap off.
 */
class OpenOrderLimit
{
    public const SETTING = 'orders.max_open_per_customer';

    public const DEFAULT = 3;

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly OrderRepository $orders,
    ) {}

    /**
     * @throws TooManyOpenOrdersException
     */
    public function assertCanPlace(int $userId): void
    {
        $limit = $this->settings->integer(self::SETTING, self::DEFAULT);

        if ($limit > 0 && $this->orders->countOpenUnpaidForUser($userId) >= $limit) {
            throw TooManyOpenOrdersException::make($limit);
        }
    }
}
