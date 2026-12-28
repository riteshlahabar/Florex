<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Repositories\ContactSubmissionRepository;

/**
 * Deletes the contact form messages left with a mobile number whose account is
 * being deleted.
 */
class EraseContactMessagesAction
{
    public function __construct(private readonly ContactSubmissionRepository $submissions) {}

    public function handle(string $phone): void
    {
        $this->submissions->deleteForPhone($phone);
    }
}
