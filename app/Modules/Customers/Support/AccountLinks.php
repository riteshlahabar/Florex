<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

/**
 * The customer's account pages, in order.
 *
 * One list for the account sidebar and the header account dropdown, so the two
 * can never offer different pages.
 */
final class AccountLinks
{
    /**
     * key => [route name, sidebar glyph, label]
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function all(): array
    {
        return [
            'dashboard' => ['account.dashboard', '⌂', 'Dashboard'],
            'orders' => ['account.orders.index', '▤', 'My Orders'],
            'wishlist' => ['account.wishlist', '♡', 'My Wishlist'],
            'addresses' => ['account.addresses', '⌖', 'Saved Addresses'],
            'profile' => ['account.profile', '♙', 'Account Details'],
        ];
    }
}
