<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Customers\Actions\DeleteAccountAction;
use Florex\Customers\Actions\SendAccountDeletionCodeAction;
use Florex\Customers\Exceptions\AccountHasOpenOrdersException;
use Florex\Customers\Exceptions\OtpAttemptsExceededException;
use Florex\Customers\Exceptions\OtpDeliveryFailedException;
use Florex\Customers\Exceptions\OtpExpiredException;
use Florex\Customers\Exceptions\OtpInvalidException;
use Florex\Customers\Exceptions\OtpThrottledException;
use Florex\Customers\Http\Requests\DeleteAccountRequest;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\PhoneOtpRepository;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Deleting an account from the website, without the mobile app: the address
 * Google Play and the App Store ask for. Anyone can read what is deleted and
 * what is kept; only a signed-in customer can do it, and only to their own
 * account. The same Actions back the app.
 */
final class AccountDeletionController
{
    /** Set once a code is on its way, so the page asks for it. */
    private const string CODE_SENT = 'florex.deletion_code_sent';

    public function show(Request $request, PhoneOtpRepository $otps, OtpPolicy $policy): View
    {
        $user = $request->user();
        $codeSent = $user !== null && $request->session()->get(self::CODE_SENT) === $user->id;

        return view('storefront.delete-account', [
            'customer' => $user,
            'codeSent' => $codeSent,
            'codeLength' => $policy->codeLength(),
            'expiresInMinutes' => $policy->ttlMinutes(),
            'resendIn' => $codeSent
                ? ($otps->latestFor((string) $user->phone)?->cooldownRemaining($policy->resendSeconds()) ?? 0)
                : 0,
        ]);
    }

    /**
     * Behind `auth`, which brings a guest back here after signing in.
     */
    public function start(): RedirectResponse
    {
        return redirect()->route('delete-account');
    }

    public function sendCode(Request $request, SendAccountDeletionCodeAction $sendCode): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $sendCode->handle($user, $request->ip());
        } catch (AccountHasOpenOrdersException|OtpThrottledException|OtpDeliveryFailedException $e) {
            return redirect()->route('delete-account')->withErrors(['code' => $e->getMessage()]);
        }

        $request->session()->put(self::CODE_SENT, $user->id);

        return redirect()->route('delete-account')->with('status', 'A code is on its way to '.$user->phone.' on WhatsApp.');
    }

    public function destroy(DeleteAccountRequest $request, DeleteAccountAction $deleteAccount): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $deleteAccount->handle($user, $request->code());
        } catch (AccountHasOpenOrdersException|OtpInvalidException|OtpExpiredException|OtpAttemptsExceededException $e) {
            return redirect()->route('delete-account')->withErrors(['code' => $e->getMessage()]);
        }

        // As LoginController::destroy: staff signed in to the admin panel in the
        // same browser share this session, so it is renewed and not invalidated.
        Auth::guard('web')->logout();

        $request->session()->forget(['url.intended', self::CODE_SENT]);
        $request->session()->migrate(true);
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your FLOREX account has been deleted.');
    }
}
