<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Repositories\ContactSubmissionRepository;

/**
 * How many contact-form enquiries nobody has opened yet. Read by the admin
 * dashboard and the sidebar badge.
 */
class CountNewEnquiriesAction
{
    public function __construct(private readonly ContactSubmissionRepository $enquiries) {}

    public function handle(): int
    {
        return $this->enquiries->countByStatus(ContactSubmissionStatus::New);
    }
}
