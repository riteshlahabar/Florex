<?php

declare(strict_types=1);

namespace Florex\Notifications\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Florex\Notifications\Actions\UnsubscribeFromOffersAction;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The unsubscribe link of a marketing email. Opening it changes nothing, since
 * mail scanners open every link; the button, or the mail program's own
 * one-click unsubscribe, posts to the same signed address.
 */
final class UnsubscribeController extends Controller
{
    public function show(Request $request): View
    {
        return view('storefront.unsubscribe', ['action' => $request->getRequestUri(), 'done' => false]);
    }

    public function store(int $customer, UnsubscribeFromOffersAction $unsubscribe): View
    {
        $unsubscribe->handle($customer);

        return view('storefront.unsubscribe', ['action' => null, 'done' => true]);
    }
}
