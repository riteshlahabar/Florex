<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Cart\Actions\MergeGuestCartAction;
use Florex\Customers\Actions\CompleteSignInAction;
use Florex\Customers\Actions\SendEmailOtpAction;
use Florex\Customers\Enums\SignInMode;
use Florex\Customers\Exceptions\AccountNotFoundException;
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
use Florex\Customers\Support\PendingSignIn;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Email login, and the code screen that finishes both login and sign-up.
 *
 * Login asks for the email, then the code - nothing else. Sign-up starts in
 * RegisterController (name and email) and finishes on the same code screen.
 * A login for an address with no account does not dead-end: the code screen
 * asks for a name and the same code creates the account.
 *
 * FLOREX issues and checks the code itself; the address is held by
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

        (new PendingSignIn($request->session()))->start($email, SignInMode::Login);

        return redirect()->route('login.verify');
    }

    public function verify(Request $request, EmailOtpRepository $otps, OtpPolicy $policy): View|RedirectResponse
    {
        $pending = new PendingSignIn($request->session());
        $email = $pending->email();

        // Landing here without having given an address is a flow restart.
        if ($email === null) {
            return redirect()->route('login');
        }

        return view('storefront.auth.verify', [
            'email' => $email,
            'isSignup' => $pending->mode() === SignInMode::Signup,
            'askName' => $pending->asksForName(),
            'codeLength' => $policy->codeLength(),
            'expiresInMinutes' => $policy->ttlMinutes(),
            // Read from the code's own row, so the page cannot offer a resend
            // the Action is about to refuse.
            'resendIn' => $otps->latestFor($email)?->cooldownRemaining($policy->resendSeconds()) ?? 0,
        ]);
    }

    /**
     * Another code for the same address, from the verify screen.
     */
    public function resend(Request $request, SendEmailOtpAction $sendOtp): RedirectResponse
    {
        $email = (new PendingSignIn($request->session()))->email();

        if ($email === null) {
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
        CompleteSignInAction $completeSignIn,
        MergeGuestCartAction $mergeGuestCart,
    ): RedirectResponse {
        $pending = new PendingSignIn($request->session());
        $email = $pending->email();

        if ($email === null) {
            return redirect()->route('login');
        }

        // A name typed on the code screen turns a login with no account into
        // a sign-up; otherwise the mode is the one the customer started with.
        $typedName = $pending->asksForName() ? $request->customerName() : null;
        $mode = $typedName !== null ? SignInMode::Signup : $pending->mode();

        try {
            $user = $completeSignIn->handle($email, $request->code(), $mode, $typedName ?? $pending->name());
        } catch (AccountNotFoundException $e) {
            $pending->askForName();

            return back()->withInput($request->only('code'))->withErrors(['name' => $e->getMessage()]);
        } catch (OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException|CustomerDisabledException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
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
