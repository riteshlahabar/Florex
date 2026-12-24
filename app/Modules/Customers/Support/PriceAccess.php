<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Exceptions\ApprovalRequiredException;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\CustomerApprovalRepository;
use Illuminate\Support\Facades\Auth;

/**
 * Who may see prices and buy: a signed-in customer FLOREX has approved. The one
 * definition for the website, the API, the cart, coupons and orders.
 */
class PriceAccess
{
    public function __construct(private readonly CustomerApprovalRepository $approvals) {}

    /**
     * May whoever is making this request see prices? The catalogue is public,
     * so its routes carry no guard: both sign-ins are asked, the website's
     * session and the app's token.
     */
    public function visible(): bool
    {
        $customer = $this->customer();

        return $customer !== null && $customer->is_active !== false && $customer->approval_status === ApprovalStatus::Approved;
    }

    public function customer(): ?User
    {
        $customer = Auth::guard('web')->user() ?? Auth::guard('sanctum')->user();

        return $customer instanceof User ? $customer : null;
    }

    /**
     * @throws ApprovalRequiredException
     */
    public function assertCanBuy(?int $userId): void
    {
        if ($userId === null || ! $this->approvals->isApproved($userId)) {
            throw ApprovalRequiredException::make($this->customer()?->approval_status);
        }
    }
}
