<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Customers\Actions\SendPhoneOtpAction;
use Florex\Customers\Enums\SignInMode;
use Florex\Customers\Exceptions\OtpDeliveryFailedException;
use Florex\Customers\Exceptions\OtpThrottledException;
use Florex\Customers\Http\Requests\Web\SignUpRequest;
use Florex\Customers\Support\PendingSignIn;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Sign-up: the customer's details and mobile number, then the code screen LoginController
 * shows for both flows.
 *
 * The answer is the same whether or not the number already has an account,
 * so this form cannot be used to find out who is a customer. A number that
 * does have one is simply signed in once its code is verified.
 */
class RegisterController
{
    public function create(): View
    {
        return view('storefront.auth.register');
    }

    public function store(SignUpRequest $request, SendPhoneOtpAction $sendOtp): RedirectResponse
    {
        $phone = $request->phoneNumber();

        try {
            $sendOtp->handle($phone, $request->ip());
        } catch (OtpThrottledException|OtpDeliveryFailedException $e) {
            return back()->withInput()->withErrors(['phone' => $e->getMessage()]);
        }

        (new PendingSignIn($request->session()))->start(
            $phone,
            SignInMode::Signup,
            $request->signUpDetails(),
            $request->boolean('promotional_email'),
        );

        return redirect()->route('login.verify');
    }
}
