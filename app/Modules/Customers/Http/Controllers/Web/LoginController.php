<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Cart\Actions\MergeGuestCartAction;
use Florex\Customers\Actions\CompleteSignInAction;
use Florex\Customers\Actions\SendPhoneOtpAction;
use Florex\Customers\Enums\SignInMode;
use Florex\Customers\Exceptions\AccountNotFoundException;
use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Exceptions\EmailInUseException;
use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpDeliveryFailedException;
use Florex\Customers\Exceptions\OtpExpiredException;
use Florex\Customers\Exceptions\OtpInvalidException;
use Florex\Customers\Exceptions\OtpThrottledException;
use Florex\Customers\Http\Requests\SendPhoneOtpRequest;
use Florex\Customers\Http\Requests\Web\VerifyOtpRequest;
use Florex\Customers\Repositories\PhoneOtpRepository;
use Florex\Customers\Support\OtpPolicy;
use Florex\Customers\Support\PendingSignIn;
use Florex\Notifications\Actions\UpdateNotificationPreferencesAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mobile-number login, and the code screen that finishes both login and sign-up.
 *
 * Login asks for the number, then the code - nothing else. Sign-up starts in
 * RegisterController and finishes on the same code screen. A login for a
 * number with no account does not dead-end: the code screen asks for the
 * sign-up details and the same code creates the account.
 *
 * FLOREX issues and checks the code itself; the number is held by
 * PendingSignIn in the session, never in a form field. The same Actions back
 * the API, so web and app cannot diverge on how a code is issued or checked.
 */
class LoginController
{
    public function create(): View
    {
        return view('storefront.auth.login');
    }

    /**
     * The number step: send the code, then move to the verify screen.
     */
    public function store(SendPhoneOtpRequest $request, SendPhoneOtpAction $sendOtp): RedirectResponse
    {
        $phone = $request->phoneNumber();

        try {
            $sendOtp->handle($phone, $request->ip());
        } catch (OtpThrottledException|OtpDeliveryFailedException $e) {
            return back()->withInput()->withErrors(['phone' => $e->getMessage()]);
        }

        (new PendingSignIn($request->session()))->start($phone, SignInMode::Login);

        return redirect()->route('login.verify');
    }

    public function verify(Request $request, PhoneOtpRepository $otps, OtpPolicy $policy): View|RedirectResponse
    {
        $pending = new PendingSignIn($request->session());
        $phone = $pending->phone();

        // Landing here without having given a number is a flow restart.
        if ($phone === null) {
            return redirect()->route('login');
        }

        return view('storefront.auth.verify', [
            'phone' => $phone,
            'isSignup' => $pending->mode() === SignInMode::Signup,
            'askDetails' => $pending->asksForDetails(),
            'details' => $pending->details(),
            'wantsOffers' => $pending->wantsOffers(),
            'codeLength' => $policy->codeLength(),
            'expiresInMinutes' => $policy->ttlMinutes(),
            // Read from the code's own row, so the page cannot offer a resend
            // the Action is about to refuse.
            'resendIn' => $otps->latestFor($phone)?->cooldownRemaining($policy->resendSeconds()) ?? 0,
        ]);
    }

    /**
     * Another code for the same number, from the verify screen.
     */
    public function resend(Request $request, SendPhoneOtpAction $sendOtp): RedirectResponse
    {
        $phone = (new PendingSignIn($request->session()))->phone();

        if ($phone === null) {
            return redirect()->route('login');
        }

        try {
            $sendOtp->handle($phone, $request->ip());
        } catch (OtpThrottledException|OtpDeliveryFailedException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return back()->with('status', 'A new code is on its way to '.$phone.'.');
    }

    public function confirm(
        VerifyOtpRequest $request,
        CompleteSignInAction $completeSignIn,
        MergeGuestCartAction $mergeGuestCart,
        UpdateNotificationPreferencesAction $updatePreferences,
    ): RedirectResponse {
        $pending = new PendingSignIn($request->session());
        $phone = $pending->phone();

        if ($phone === null) {
            return redirect()->route('login');
        }

        // Details typed on the code screen turn a login with no account into a
        // sign-up; otherwise they are the ones the sign-up form took, if any.
        $details = $request->signUpDetails() ?? $pending->details();

        try {
            $user = $completeSignIn->handle($phone, $request->code(), $details);
        } catch (AccountNotFoundException|EmailInUseException $e) {
            $pending->askForDetails();

            return back()->withInput()->withErrors([$e->field() => $e->getMessage()]);
        } catch (OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException|CustomerDisabledException $e) {
            return back()->withInput($request->except('code'))->withErrors(['code' => $e->getMessage()]);
        }

        // Only ever a yes: an unticked box takes back nothing a customer with an
        // account chose before.
        if ($request->wantsOffers()) {
            $updatePreferences->handle((int) $user->id, ['promotional_email' => true]);
        }

        Auth::login($user, remember: true);

        // Regenerating the session id on privilege change closes session fixation.
        $request->session()->regenerate();
        $pending->clear();

        // Whatever was in the cart before signing in becomes theirs.
        $guestToken = $request->session()->pull('florex.cart_token');

        if (is_string($guestToken) && $guestToken !== '') {
            $mergeGuestCart->handle($guestToken, $user->id);
        }

        return redirect()->intended(route('account.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        /*
         | Only the customer guard. The storefront and the admin panel share one
         | session cookie, so invalidate() would also sign out an admin using
         | the same browser. A new session id and CSRF token still end this
         | sign-in for anyone holding the old ones.
         */
        Auth::guard('web')->logout();

        $request->session()->forget('url.intended');
        $request->session()->migrate(true);
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
