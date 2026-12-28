<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use Florex\Catalog\Data\ReportableContent;
use Florex\Catalog\Enums\ReportReason;
use Florex\Catalog\Enums\ReportStatus;
use Florex\Catalog\Enums\ReportTarget;
use Florex\Catalog\Models\ContentReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ContentReportRepository
{
    public function existsFor(int $userId, ReportableContent $content): bool
    {
        return $this->about($content->target, $content->contentId)->where('user_id', $userId)->exists();
    }

    public function create(int $userId, ReportableContent $content, ReportReason $reason, ?string $note): ContentReport
    {
        return ContentReport::query()->create([
            'target' => $content->target,
            $this->column($content->target) => $content->contentId,
            'user_id' => $userId,
            'reason' => $reason,
            'note' => $note,
            'reported_text' => $content->text,
        ])->refresh();
    }

    /**
     * Closes every open report about the same content: one decision answers all
     * the customers who reported it.
     */
    public function closeOpen(ReportTarget $target, int $contentId, ReportStatus $status, int $adminId): int
    {
        return $this->about($target, $contentId)
            ->where('status', ReportStatus::Open)
            ->update([
                'status' => $status,
                'handled_by' => $adminId,
                'handled_at' => Carbon::now(),
            ]);
    }

    public function openCount(): int
    {
        return ContentReport::query()->where('status', ReportStatus::Open)->count();
    }

    /**
     * Takes out what a customer wrote in their own reports.
     */
    public function clearNotesBy(int $userId): void
    {
        ContentReport::query()->where('user_id', $userId)->update(['note' => null]);
    }

    /**
     * @return Builder<ContentReport>
     */
    private function about(ReportTarget $target, int $contentId): Builder
    {
        return ContentReport::query()
            ->where('target', $target)
            ->where($this->column($target), $contentId);
    }

    /**
     * The column that points at the content, named here and never by a request.
     */
    private function column(ReportTarget $target): string
    {
        return $target === ReportTarget::Review ? 'review_id' : 'question_id';
    }
}
