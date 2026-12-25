<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderNote;

class OrderNoteRepository
{
    public function add(Order $order, int $adminId, string $body): OrderNote
    {
        return $order->internalNotes()->create([
            'admin_user_id' => $adminId,
            'body' => $body,
        ]);
    }
}
