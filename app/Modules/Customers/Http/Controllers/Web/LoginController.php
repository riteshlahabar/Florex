<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Cart\Actions\MergeGuestCartAction;
use Florex\Customers\Actions\FindOrCreateUserAction;
use Florex\Customers\Actions\SendEmailOtpAction;
use Florex\Customers\Actions\VerifyEmailOtpAction;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpDeliveryFailedException;
use Florex\Customers\Exceptions\OtpExpiredException;
use Florex\Customers\Exceptions\OtpInvalidException;
use Florex\Customers\Exceptions\OtpThrottledException;
use Florex\Customers\Http\Requests\Web\SendOtpRequest;
use Florex\Customers\Http\Requests\Web\VerifyOtpRequest;
use Florex\Customers\Repositories\EmailOtpRepository;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Email sign-in, in two screens: enter the address, then enter the code.
 *
 * One flow serves both sign-in and sign-up - there are no passwords and the
 * email address is the unique identifier, so an address FLOREX has not seen
 * simply becomes a new customer (decision D4). The prototype's
 * email-and-password login and its separate registration page are deliberately
 * not carried over.
 *
 * FLOREX issues and checks the code itself. The address is held in the session
 * between the two screens and never in a form field: the code is only proof of
 * anything when it is checked against the address it was sent to, and a field
 * would let anyone submit somebody else's address beside a code of their own.
 *
 * The same two Actions back the API's /auth/otp endpoints, so web and app
 * cannot diverge on how a code is issued, how many guesses it survives, or
 * whether a disabled account may sign in.
 */
class LoginController
{
    /** The address being verified, between the two screens. */
    private const SESSION_EMAIL = 'florex.otp_email';

    public function create(): View
    {
        return view('storefront.auth.login');
    }

    /**
     * The address step: send the code, then move to the verify screen.
     */
    public function store(SendOtpRequest $request, SendEmailOtpAction $sendOtp): RedirectResponse
    {
        $email = $request->emailAddress();

        try {
            $sendOtp->handle($email, $request->ip());
        } catch (OtpThrottledException|OtpDeliveryFailedException $e) {
            return back()->withInput()->withErrors(['email' => $e->getMessage()]);
        }

        $request->session()->put(self::SESSION_EMAIL, $email);

        return redirect()->route('login.verify');
    }

    public function verify(Request $request, EmailOtpRepository $otps, OtpPolicy $policy): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        // Landing here without having given an address is a flow restart.
        if (! is_string($email) || $email === '') {
            return redirect()->route('login');
        }

        return view('storefront.auth.verify', [
            'email' => $email,
            'codeLength' => $policy->codeLength(),
            'expiresInMinutes' => $policy->ttlMinutes(),
            // Drives the countdown on the resend link. Read from the code's own
            // row rather than from the session, so the page cannot offer a
            // resend the Action is about to refuse.
            'resendIn' => $otps->latestFor($email)?->cooldownRemaining($policy->resendSeconds()) ?? 0,
        ]);
    }

    /**
     * Another code for the same address, from the verify screen.
     */
    public function resend(Request $request, SendEmailOtpAction $sendOtp): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! is_string($email) || $email === '') {
            return redirect()->route('login');
        }

        try {
            $sendOtp->handle($email, $request->ip());
        } catch (OtpThrottledException|OtpDeliveryFailedException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return back()->with('status', 'A new code is on its way to '.$email.'.');
    }

    public function confirm(
        VerifyOtpRequest $request,
        VerifyEmailOtpAction $verifyOtp,
        FindOrCreateUserAction $findOrCreateUser,
        MergeGuestCartAction $mergeGuestCart,
    ): RedirectResponse {
        $email = $request->session()->get(self::SESSION_EMAIL);

        if (! is_string($email) || $email === '') {
            return redirect()->route('login');
        }

        try {
            // The Action's return value is the identity, not $email itself.
            $verifiedEmail = $verifyOtp->handle($email, $request->code());
        } catch (OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        try {
            $user = $findOrCreateUser->handle($verifiedEmail, $request->customerName());
        } catch (CustomerDisabledException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        Auth::login($user, remember: true);

        // Regenerating the session id on privilege change closes session fixation.
        $request->session()->regenerate();
        $request->session()->forget(self::SESSION_EMAIL);

        /*
         | Whatever the customer put in the cart before signing in becomes
         | theirs, so signing in at checkout does not empty the basket.
         */
        $guestToken = $request->session()->pull('florex.cart_token');

        if (is_string($guestToken) && $guestToken !== '') {
            $mergeGuestCart->handle($guestToken, $user->id);
        }

        return redirect()->intended(route('account.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
