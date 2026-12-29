<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Florex\Notifications\Actions\UpdateNotificationPreferencesAction;
use Florex\Notifications\Http\Requests\UpdatePreferencesRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The offers choices on Account Details: the same request and Action as the
 * app's. Always the signed-in customer's own, never an id from the form.
 */
final class MarketingPreferenceController extends Controller
{
    public function __invoke(UpdatePreferencesRequest $request, UpdateNotificationPreferencesAction $update): RedirectResponse
    {
        $update->handle((int) $request->user()->getAuthIdentifier(), $request->optIns());

        return redirect()->route('account.profile')->with('status', 'Your choices about offers are saved.');
    }
}
