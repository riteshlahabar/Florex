<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\ReportableContent;
use Florex\Catalog\Enums\ReportReason;
use Florex\Catalog\Events\ContentReported;
use Florex\Catalog\Exceptions\AlreadyReportedException;
use Florex\Catalog\Models\ContentReport;
use Florex\Catalog\Repositories\ContentReportRepository;
use Florex\Customers\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * A customer reports a review, a question or an answer. Reporting hides
 * nothing: staff decide.
 */
class ReportContentAction
{
    public function __construct(private readonly ContentReportRepository $reports) {}

    /**
     * @throws AlreadyReportedException
     */
    public function handle(ReportableContent $content, User $user, ReportReason $reason, ?string $note = null): ContentReport
    {
        if ($this->reports->existsFor($user->id, $content)) {
            throw AlreadyReportedException::make();
        }

        try {
            $report = $this->reports->create($user->id, $content, $reason, $note);
        } catch (UniqueConstraintViolationException) {
            // Two sent at once: the unique index lets one through.
            throw AlreadyReportedException::make();
        }

        event(new ContentReported($report));

        return $report;
    }
}
