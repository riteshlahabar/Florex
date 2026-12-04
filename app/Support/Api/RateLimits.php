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

        // The OTP exchange. Deliberately tight: a Firebase ID token is a
        // bearer credential and this is where a stolen one gets tried.
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(8)->by($request->ip() ?? 'unknown'));

        // Serviceability lookups - cheap to call, and a loop over every Indian
        // PIN would map the whole delivery footprint.
        RateLimiter::for('pincode', fn (Request $request): Limit => Limit::perMinute(30)->by(self::callerKey($request)));

        // Coupon validation is a guessing surface: unlimited tries would let
        // someone enumerate live codes.
        RateLimiter::for('coupon', fn (Request $request): Limit => Limit::perMinute(10)->by(self::callerKey($request)));

        // The contact form writes a row per call.
        RateLimiter::for('contact', fn (Request $request): Limit => Limit::perMinutes(10, 3)->by($request->ip() ?? 'unknown'));

        // Razorpay's webhook. Generous - it is signature-verified and the
        // gateway legitimately retries - but not unbounded.
        RateLimiter::for('webhook', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip() ?? 'unknown'));

        // Admin sign-in: the only password in FLOREX, and the one credential
        // worth brute-forcing. Keyed by email AND ip so one attacker cannot
        // lock a known admin out of their own panel by failing on purpose.
        RateLimiter::for('admin-login', fn (Request $request): Limit => Limit::perMinutes(5, 5)
            ->by(strtolower((string) $request->input('email')).'|'.($request->ip() ?? 'unknown')));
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
