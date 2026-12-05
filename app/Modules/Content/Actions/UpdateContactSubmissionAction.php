<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Admin\Models\AdminUser;
use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Models\ContactSubmission;
use Florex\Content\Repositories\Admin\ContactSubmissionAdminRepository;

/**
 * Move a contact message along: new, in progress, closed. Whoever moves it
 * becomes its handler; reopening it as new clears the handler.
 */
final class UpdateContactSubmissionAction
{
    public function __construct(private readonly ContactSubmissionAdminRepository $submissions) {}

    public function handle(ContactSubmission $submission, ContactSubmissionStatus $status, AdminUser $admin): void
    {
        $isNew = $status === ContactSubmissionStatus::New;

        $this->submissions->recordHandling($submission, [
            'status' => $status->value,
            'handled_by' => $isNew ? null : $admin->id,
            'handled_at' => $isNew ? null : now(),
        ]);
    }
}
