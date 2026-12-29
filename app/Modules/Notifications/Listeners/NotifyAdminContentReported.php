<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Catalog\Events\ContentReported;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * Something on the shop was reported. One alert per review, question or answer,
 * however many customers report it.
 */
class NotifyAdminContentReported
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(ContentReported $event): void
    {
        $report = $event->report;
        $kind = $report->target->label();
        $product = (string) $report->product()?->name;

        $this->alertAdmin->handle(
            NotificationEvent::AdminContentReported,
            [
                'title' => "{$kind} on {$product}",
                'message' => "A customer reported this (reason: {$report->reason->label()}):\n\n{$report->reported_text}\n\nKeep it or take it down from Catalogue > Reported content in the admin panel.",
            ],
            reference: $report->target->value.':'.($report->review_id ?? $report->question_id),
        );
    }
}
