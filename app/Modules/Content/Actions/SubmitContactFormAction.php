<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Events\ContactFormSubmitted;
use Florex\Content\Exceptions\InvalidContactTopicException;
use Florex\Content\Models\ContactSubmission;
use Florex\Content\Repositories\ContactSubmissionRepository;
use Florex\Content\Support\ContactTopics;

/**
 * A public contact message. Stored as `new` for an admin to pick up.
 *
 * The topic is checked against the admin-editable `contact.topics` setting
 * rather than an enum, because the list is content. A topic that is not on the
 * list is refused instead of stored, so the admin queue cannot be used as a
 * free-text field by anything posting straight at the endpoint.
 */
class SubmitContactFormAction
{
    public function __construct(
        private readonly ContactSubmissionRepository $submissions,
        private readonly ContactTopics $topics,
    ) {}

    /**
     * @param  string  $contact  a phone number or email - the form asks for one
     *                           reply-to field, not both
     *
     * @throws InvalidContactTopicException
     */
    public function handle(
        string $name,
        string $contact,
        string $topic,
        string $message,
        ?string $orderNumber = null,
    ): ContactSubmission {
        $this->assertTopicIsOffered($topic);

        $submission = $this->submissions->create([
            'name' => trim($name),
            'contact' => trim($contact),
            'topic' => $topic,
            'order_number' => $orderNumber === null ? null : trim($orderNumber),
            'message' => trim($message),
            'status' => ContactSubmissionStatus::New,
        ]);

        event(new ContactFormSubmitted($submission));

        return $submission;
    }

    /**
     * @throws InvalidContactTopicException
     */
    private function assertTopicIsOffered(string $topic): void
    {
        $offered = $this->topics->offered();

        // An unconfigured list would otherwise refuse every message, which
        // would silently break the contact page.
        if ($offered === []) {
            return;
        }

        if (! in_array($topic, $offered, true)) {
            throw InvalidContactTopicException::make();
        }
    }
}
