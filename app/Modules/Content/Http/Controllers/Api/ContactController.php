<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Content\Actions\SubmitContactFormAction;
use Florex\Content\Http\Requests\SubmitContactRequest;
use Illuminate\Http\JsonResponse;

/**
 * POST /content/contact
 *
 * Public and throttled: it writes a row an admin has to read, so it is the
 * obvious thing to flood. The offered topics come from the admin-editable
 * `contact.topics` setting and are checked inside the Action - the client reads
 * the same list from GET /content/settings to build its dropdown.
 */
final class ContactController extends Controller
{
    public function __invoke(SubmitContactRequest $request, SubmitContactFormAction $submitContactForm): JsonResponse
    {
        $submitContactForm->handle(
            name: (string) $request->validated('name'),
            contact: (string) $request->validated('contact'),
            topic: (string) $request->validated('topic'),
            message: (string) $request->validated('message'),
            orderNumber: $request->validated('order_number'),
        );

        // The submission itself is of no use to the client - it is an admin
        // queue row - so this acknowledges rather than echoing it back.
        return ApiResponse::created([
            'message' => 'Thank you. We will get back to you shortly.',
        ]);
    }
}
