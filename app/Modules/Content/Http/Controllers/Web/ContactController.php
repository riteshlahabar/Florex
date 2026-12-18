<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Web;

use Florex\Content\Actions\GetPageAction;
use Florex\Content\Actions\SubmitContactFormAction;
use Florex\Content\Exceptions\InvalidContactTopicException;
use Florex\Content\Http\Requests\Web\ContactRequest;
use Florex\Content\Support\ContactTopics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * The contact page: admin-managed copy plus the enquiry form.
 *
 * Topics come from the admin-editable `contact.topics` setting and the Action
 * refuses anything off that list, so a hand-edited select cannot file an
 * enquiry under a category the client never created.
 *
 * Rate limiting is this controller's job, not the Action's - a public form
 * with no limiter is an open invitation to flood the client's inbox. Applied
 * as route middleware.
 */
class ContactController
{
    public function create(GetPageAction $getPage, ContactTopics $topics): View
    {
        return view('storefront.contact', [
            // The page row is optional: no row simply means no intro copy.
            'page' => $getPage->handle('contact'),
            'topics' => $topics->offered(),
        ]);
    }

    public function store(ContactRequest $request, SubmitContactFormAction $submit): RedirectResponse
    {
        try {
            $submit->handle(
                $request->senderName(),
                $request->replyTo(),
                $request->enquiryTopic(),
                $request->enquiryMessage(),
                $request->referencedOrderNumber(),
            );
        } catch (InvalidContactTopicException) {
            return back()
                ->withInput()
                ->withErrors(['topic' => 'Please choose one of the listed topics.']);
        }

        return redirect()
            ->route('contact')
            ->with('status', 'Thank you - your enquiry has been sent to the FLOREX team.');
    }
}
