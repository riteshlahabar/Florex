<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Repositories\PayerDetailsRepository;

/**
 * Takes the payer's email, number, UPI id and card details out of the Razorpay
 * answers FLOREX stored, for an account being deleted. Payments and refunds are
 * financial records and are kept.
 */
class ErasePayerDetailsAction
{
    public function __construct(private readonly PayerDetailsRepository $payers) {}

    public function handle(int $userId): void
    {
        $this->payers->eraseForUser($userId);
    }
}
