<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Customers\Actions\UpdateProfileAction;
use Florex\Customers\Http\Requests\Web\UpdateProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The customer's own profile.
 *
 * The phone number is not editable: it is the account's identity and is only
 * ever established by a verified Firebase token. Acting on the authenticated
 * user rather than on an id from the request is what keeps this free of IDOR.
 */
class ProfileController
{
    public function edit(Request $request): View
    {
        return view('storefront.account.profile', [
            'customer' => $request->user(),
        ]);
    }

    public function update(UpdateProfileRequest $request, UpdateProfileAction $updateProfile): RedirectResponse
    {
        $updateProfile->handle(
            $request->user(),
            $request->customerName(),
            $request->emailAddress(),
        );

        return redirect()
            ->route('account.profile')
            ->with('status', 'Your profile has been updated.');
    }
}
