<?php

declare(strict_types=1);

namespace Florex\Content\Events;

use Florex\Content\Models\ContactSubmission;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Someone sent the contact form. Notifications raises the admin alert so the
 * message is answered rather than found later in the queue.
 */
class ContactFormSubmitted implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly ContactSubmission $submission) {}
}
