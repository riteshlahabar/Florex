<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Customers\Actions\UpdateProfileAction;
use Florex\Customers\Http\Requests\UpdateProfileRequest;
use Florex\Notifications\Repositories\NotificationPreferenceRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The customer's own profile.
 *
 * The mobile number is not editable: it is the account's identity and is only
 * ever established by a verified one-time code. Acting on the authenticated
 * user rather than on an id from the request is what keeps this free of IDOR.
 */
class ProfileController
{
    public function edit(Request $request, NotificationPreferenceRepository $preferences): View
    {
        return view('storefront.account.profile', [
            'customer' => $request->user(),
            'offers' => $preferences->forUser((int) $request->user()->getAuthIdentifier()),
        ]);
    }

    public function update(UpdateProfileRequest $request, UpdateProfileAction $updateProfile): RedirectResponse
    {
        $updateProfile->handle(
            $request->user(),
            (string) $request->validated('name'),
            (string) $request->validated('email'),
            $request->details(),
        );

        return redirect()
            ->route('account.profile')
            ->with('status', 'Your profile has been updated.');
    }
}
