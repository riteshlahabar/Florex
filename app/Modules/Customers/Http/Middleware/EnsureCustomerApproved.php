<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Middleware;

use Closure;
use Florex\Customers\Exceptions\ApprovalRequiredException;
use Florex\Customers\Support\PriceAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the cart and checkout routes to a customer who is not approved. Runs
 * after `auth`. The Actions behind them check again on their own.
 */
final class EnsureCustomerApproved
{
    public function __construct(private readonly PriceAccess $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->access->visible()) {
            return $next($request);
        }

        $refusal = ApprovalRequiredException::make($this->access->customer()?->approval_status);

        if ($request->is('api/*') || $request->expectsJson()) {
            throw $refusal;
        }

        // The account page says what the status is and what to do about it.
        return redirect()->route('account.dashboard');
    }
}
