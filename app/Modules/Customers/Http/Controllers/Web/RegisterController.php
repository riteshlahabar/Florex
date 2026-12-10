<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Customers\Actions\SendEmailOtpAction;
use Florex\Customers\Enums\SignInMode;
use Florex\Customers\Exceptions\OtpDeliveryFailedException;
use Florex\Customers\Exceptions\OtpThrottledException;
use Florex\Customers\Http\Requests\Web\SignUpRequest;
use Florex\Customers\Support\PendingSignIn;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Sign-up: a name and an email address, then the code screen LoginController
 * shows for both flows.
 *
 * The answer is the same whether or not the address already has an account,
 * so this form cannot be used to find out who is a customer. An address that
 * does have one is simply signed in once its code is verified.
 */
class RegisterController
{
    public function create(): View
    {
        return view('storefront.auth.register');
    }

    public function store(SignUpRequest $request, SendEmailOtpAction $sendOtp): RedirectResponse
    {
        $email = $request->emailAddress();

        try {
            $sendOtp->handle($email, $request->ip());
        } catch (OtpThrottledException|OtpDeliveryFailedException $e) {
            return back()->withInput()->withErrors(['email' => $e->getMessage()]);
        }

        (new PendingSignIn($request->session()))->start($email, SignInMode::Signup, $request->customerName());

        return redirect()->route('login.verify');
    }
}
