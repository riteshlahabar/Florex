<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Controllers\Web;

use Florex\Customers\Actions\RemoveCustomerAvatarAction;
use Florex\Customers\Actions\UpdateCustomerAvatarAction;
use Florex\Customers\Http\Requests\UpdateAvatarRequest;
use Florex\Customers\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The signed-in customer's profile photo, from the account profile page.
 *
 * The same Request and Actions as the app's AvatarController, so web and app
 * hold the photo to the same rules. Both act on the authenticated user, never
 * on an id from the request.
 */
final class AvatarController
{
    public function store(UpdateAvatarRequest $request, UpdateCustomerAvatarAction $updateAvatar): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $updateAvatar->handle($user, $request->photo());

        return redirect()->route('account.profile')->with('status', 'Your profile photo has been updated.');
    }

    public function destroy(Request $request, RemoveCustomerAvatarAction $removeAvatar): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $removeAvatar->handle($user);

        return redirect()->route('account.profile')->with('status', 'Your profile photo has been removed.');
    }
}
