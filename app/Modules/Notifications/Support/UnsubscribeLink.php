<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Illuminate\Support\Facades\URL;

/**
 * The link in a marketing email that stops them without signing in. Signed, so
 * nobody can change the number in it and unsubscribe somebody else. Only the
 * path is signed: the link still works behind another host name or a proxy. It
 * does not expire, because an old email must still be able to stop new ones.
 */
final class UnsubscribeLink
{
    public static function for(int $userId): string
    {
        return url(URL::signedRoute('marketing.unsubscribe', ['customer' => $userId], absolute: false));
    }

    private function __construct() {}
}
