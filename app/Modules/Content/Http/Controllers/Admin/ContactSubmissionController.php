<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Florex\Admin\Models\AdminUser;
use Florex\Content\Actions\UpdateContactSubmissionAction;
use Florex\Content\Http\Requests\Admin\ContactSubmissionStatusRequest;
use Florex\Content\Models\ContactSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Messages sent through the storefront contact form. Staff read them and move
 * them along; nobody creates, imports or deletes one - each is a customer's
 * own words.
 */
final class ContactSubmissionController extends Controller
{
    public function index(): View
    {
        return view('admin.customers.messages.index');
    }

    public function show(ContactSubmission $message): View
    {
        return view('admin.customers.messages.show', ['submission' => $message->load('handler')]);
    }

    public function update(
        ContactSubmissionStatusRequest $request,
        ContactSubmission $message,
        UpdateContactSubmissionAction $update,
    ): RedirectResponse {
        /** @var AdminUser $admin */
        $admin = $request->user('admin');

        $update->handle($message, $request->newStatus(), $admin);

        return redirect()->route('admin.customers.messages.index')->with('status', "Message from {$message->name} updated.");
    }
}
