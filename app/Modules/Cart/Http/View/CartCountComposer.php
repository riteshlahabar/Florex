<?php

declare(strict_types=1);

namespace Florex\Cart\Http\View;

use Florex\Cart\Actions\CountCartItemsAction;
use Florex\Cart\Http\Support\GuestCartSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Supplies `$cartCount` to the storefront layout's header badge.
 *
 * Lives in the Cart module so Content's chrome composer takes no dependency
 * on Cart. Reads the session token only if a session has started - it never
 * mints one, so a first-time visitor costs no cart row.
 */
final readonly class CartCountComposer
{
    public function __construct(
        private Request $request,
        private CountCartItemsAction $count,
    ) {}

    public function compose(View $view): void
    {
        if ($view->offsetExists('cartCount')) {
            return;
        }

        $userId = $this->request->user()?->getAuthIdentifier();
        $token = $this->request->hasSession() ? $this->request->session()->get(GuestCartSession::KEY) : null;

        $view->with('cartCount', $this->count->handle(
            $userId === null ? null : (int) $userId,
            is_string($token) ? $token : null,
        ));
    }
}
