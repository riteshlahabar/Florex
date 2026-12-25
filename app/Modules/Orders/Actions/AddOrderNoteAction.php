<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderNote;
use Florex\Orders\Repositories\OrderNoteRepository;

/**
 * A member of staff leaves a note on an order for the others. It changes
 * nothing about the order and tells the customer nothing.
 */
class AddOrderNoteAction
{
    public function __construct(private readonly OrderNoteRepository $notes) {}

    public function handle(Order $order, int $adminId, string $body): OrderNote
    {
        return $this->notes->add($order, $adminId, $body);
    }
}
