<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\ReportStatus;
use Florex\Catalog\Enums\ReportTarget;
use Florex\Catalog\Models\ContentReport;
use Florex\Catalog\Repositories\ContentReportRepository;
use Illuminate\Support\Facades\DB;

/**
 * Staff decide a report: keep the content, or take it down. Every open report
 * about the same content is closed with the same decision.
 *
 * Taking an answer down removes the answer and leaves the question published.
 */
class ResolveReportAction
{
    public function __construct(
        private readonly ContentReportRepository $reports,
        private readonly RejectReviewAction $rejectReview,
        private readonly RejectQuestionAction $rejectQuestion,
        private readonly AnswerQuestionAction $answerQuestion,
    ) {}

    public function handle(ContentReport $report, int $adminId, bool $takeDown): void
    {
        if ($report->status !== ReportStatus::Open) {
            return;
        }

        DB::transaction(function () use ($report, $adminId, $takeDown): void {
            if ($takeDown) {
                $this->takeDown($report, $adminId);
            }

            $this->reports->closeOpen(
                $report->target,
                (int) ($report->review_id ?? $report->question_id),
                $takeDown ? ReportStatus::Removed : ReportStatus::Kept,
                $adminId,
            );
        });
    }

    private function takeDown(ContentReport $report, int $adminId): void
    {
        match ($report->target) {
            ReportTarget::Review => $report->review && $this->rejectReview->handle($report->review, $adminId),
            ReportTarget::Question => $report->question && $this->rejectQuestion->handle($report->question),
            ReportTarget::Answer => $report->question && $this->answerQuestion->handle($report->question, $adminId, null),
        };
    }
}
