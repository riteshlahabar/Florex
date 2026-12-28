<?php

declare(strict_types=1);

namespace App\Support\Api;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Named throttles for the API.
 *
 * docs/03-api/conventions.md requires throttling on auth, PIN lookup, coupon
 * validation and the contact form - the four endpoints worth abusing. Auth and
 * PIN lookup are keyed by IP because the caller is not yet authenticated there;
 * everything else prefers the user id so one noisy network cannot throttle a
 * whole building of customers.
 *
 * A throttled response is rendered by ApiExceptionRenderer as RATE_LIMITED and
 * keeps its Retry-After header.
 */
final class RateLimits
{
    public static function define(): void
    {
        // The blanket limit every /api/v1 route inherits.
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(90)->by(self::callerKey($request)));

        // Sign-in. Deliberately tight: this is where a code would be
        // guessed, and where FLOREX is asked to send mail to an address.
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(8)->by($request->ip() ?? 'unknown'));

        // Serviceability lookups - cheap to call, and a loop over every Indian
        // PIN would map the whole delivery footprint.
        RateLimiter::for('pincode', fn (Request $request): Limit => Limit::perMinute(30)->by(self::callerKey($request)));

        // Coupon validation is a guessing surface: unlimited tries would let
        // someone enumerate live codes.
        RateLimiter::for('coupon', fn (Request $request): Limit => Limit::perMinute(10)->by(self::callerKey($request)));

        // Profile photo upload and removal: each call writes a file to disk.
        RateLimiter::for('avatar', fn (Request $request): Limit => Limit::perMinute(10)->by(self::callerKey($request)));

        // Writing a review: each one is a row a moderator has to read. Per
        // customer, the same limit on the website and the app.
        RateLimiter::for('review', fn (Request $request): Limit => Limit::perMinute(5)
            ->by(self::customerKey($request)));

        // Questions and reports are rows staff must read: a few a minute and a
        // daily cap, per customer on either client.
        foreach (['question', 'report'] as $kind) {
            RateLimiter::for($kind, fn (Request $request): array => [
                Limit::perMinute(3)->by('minute:'.self::customerKey($request)),
                Limit::perDay(20)->by('day:'.self::customerKey($request)),
            ]);
        }

        // The contact form writes a row per call.
        RateLimiter::for('contact', fn (Request $request): Limit => Limit::perMinutes(10, 3)->by($request->ip() ?? 'unknown'));

        // Razorpay's webhook. Generous - it is signature-verified and the
        // gateway legitimately retries - but not unbounded.
        RateLimiter::for('webhook', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip() ?? 'unknown'));

        // Placing an order holds stock, a slot place and a coupon use, so a
        // loop of placements could empty the shop. Per customer, web or app.
        RateLimiter::for('checkout', fn (Request $request): Limit => Limit::perMinute(5)
            ->by(self::customerKey($request)));

        // Pay now and payment verification: each may call Razorpay.
        RateLimiter::for('payment', fn (Request $request): Limit => Limit::perMinute(10)
            ->by(self::customerKey($request)));

        /*
         | Admin sign-in: the only password in FLOREX, and the one credential
         | worth brute-forcing. Two limits:
         | - email AND ip, tight, so one attacker cannot lock a known admin out
         |   of their own panel by failing on purpose from elsewhere;
         | - email alone, looser, so rotating through many IPs still caps the
         |   guesses against one account at 20 an hour.
         */
        RateLimiter::for('admin-login', fn (Request $request): array => [
            Limit::perMinutes(5, 5)->by(self::adminEmail($request).'|'.($request->ip() ?? 'unknown')),
            Limit::perHour(20)->by('admin-email:'.self::adminEmail($request)),
        ]);
    }

    private static function adminEmail(Request $request): string
    {
        return strtolower(trim((string) $request->input('email')));
    }

    /**
     * The customer on either client: a storefront session or an app token.
     */
    private static function customerKey(Request $request): string
    {
        $id = $request->user('web')?->getAuthIdentifier() ?? $request->user('sanctum')?->getAuthIdentifier();

        return $id !== null
            ? 'user:'.$id
            : 'ip:'.($request->ip() ?? 'unknown');
    }

    /**
     * An authenticated caller is throttled as a person; everyone else by IP.
     *
     * The guard is named explicitly. Limiters run on public and guest-capable
     * routes too, which do not carry the `auth:sanctum` middleware - and
     * without it a bare `$request->user()` asks the session guard and returns
     * null for a bearer token. Every signed-in caller would then be throttled
     * by IP, so a household or an office on one address would share a limit
     * that is meant to be per customer.
     */
    private static function callerKey(Request $request): string
    {
        $id = $request->user('sanctum')?->getAuthIdentifier();

        return $id !== null
            ? 'user:'.$id
            : 'ip:'.($request->ip() ?? 'unknown');
    }

    private function __construct() {}
}
