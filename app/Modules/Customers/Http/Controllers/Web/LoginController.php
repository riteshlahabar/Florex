<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Cart\Actions\MergeGuestCartAction;
use Florex\Customers\Actions\FindOrCreateUserAction;
use Florex\Customers\Contracts\VerifiesFirebaseTokens;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Exceptions\FirebaseTokenInvalidException;
use Florex\Customers\Exceptions\PhoneClaimMissingException;
use Florex\Customers\Http\Requests\Web\SendOtpRequest;
use Florex\Customers\Http\Requests\Web\VerifyOtpRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Phone sign-in, in two screens: enter the number, then enter the OTP.
 *
 * One flow serves both sign-in and sign-up - there are no passwords and phone
 * is the unique identifier, so a number FLOREX has not seen simply becomes a
 * new customer (decision D4). The prototype's email-and-password login and
 * its separate registration page are deliberately not carried over.
 *
 * Firebase issues and checks the OTP in the browser. What reaches this
 * controller is the resulting ID token, whose signature, issuer, audience and
 * expiry are verified server-side; the phone number is then taken only from
 * the verified claims. A phone number typed into a form is never trusted as
 * proof of anything.
 *
 * The same verifier and the same FindOrCreateUserAction back the API's
 * /auth/firebase endpoint, so web and app cannot diverge on who a customer is
 * or on whether a disabled account may sign in.
 */
class LoginController
{
    public function create(): View
    {
        return view('storefront.auth.login');
    }

    /**
     * The phone step. Firebase sends the OTP from the browser, so this only
     * validates the number's shape and carries it to the next screen.
     */
    public function store(SendOtpRequest $request): RedirectResponse
    {
        $request->session()->put('florex.otp_phone', $request->phoneNumber());

        return redirect()->route('login.verify');
    }

    public function verify(Request $request): View|RedirectResponse
    {
        // Landing here without having given a number is a flow restart.
        if (! $request->session()->has('florex.otp_phone')) {
            return redirect()->route('login');
        }

        return view('storefront.auth.verify', [
            'phone' => $request->session()->get('florex.otp_phone'),
        ]);
    }

    public function confirm(
        VerifyOtpRequest $request,
        VerifiesFirebaseTokens $verifier,
        FindOrCreateUserAction $findOrCreateUser,
        MergeGuestCartAction $mergeGuestCart,
    ): RedirectResponse {
        try {
            $verified = $verifier->verify($request->firebaseToken());
        } catch (FirebaseTokenInvalidException|PhoneClaimMissingException) {
            return back()->withErrors([
                'firebase_token' => 'That one-time password could not be verified. Please try again.',
            ]);
        }

        try {
            $user = $findOrCreateUser->handle(
                $verified->uid,
                $verified->phone,
                $request->customerName(),
            );
        } catch (CustomerDisabledException) {
            return back()->withErrors([
                'firebase_token' => 'This account is not active. Please contact FLOREX support.',
            ]);
        }

        Auth::login($user, remember: true);

        // Regenerating the session id on privilege change closes session fixation.
        $request->session()->regenerate();
        $request->session()->forget('florex.otp_phone');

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
