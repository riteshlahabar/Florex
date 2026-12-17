<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\LegacyOrderStatusRepository;
use Illuminate\Support\Facades\DB;

/**
 * One-off: rewrites existing order rows from the old combined status to the
 * separate order status + payment status. Status history is never touched.
 *
 *   pending_payment  -> awaiting_confirmation, payment pending (unchanged)
 *   paid             -> awaiting_confirmation, payment paid
 *   preparing        -> processing
 *   out_for_delivery -> dispatched
 *   payment_failed   -> expired, payment failed
 *   refunded         -> rejected if it was rejected, otherwise cancelled
 *
 * Any row whose payment status reads "refunded" is re-derived from the refunds
 * table: refunded only when processed refunds cover the payment, partially
 * refunded when they cover part of it, refund pending otherwise.
 *
 * A dry run computes the same result and writes nothing. A real run commits in
 * chunks, and each write is guarded by the values it read, so it is safe to
 * re-run and a row changed meanwhile is skipped, not overwritten.
 */
class SeparateOrderStatusesAction
{
    private const CHUNK = 200;

    /** @var array<string, string> */
    private const STATUS_MAP = [
        'pending_payment' => 'awaiting_confirmation',
        'paid' => 'awaiting_confirmation',
        'preparing' => 'processing',
        'out_for_delivery' => 'dispatched',
        'payment_failed' => 'expired',
    ];

    public function __construct(private readonly LegacyOrderStatusRepository $legacy) {}

    /**
     * @return array{mappings: array<string, int>, skipped: int, failed_with_coupon: int}
     */
    public function handle(bool $dryRun): array
    {
        $report = ['mappings' => [], 'skipped' => 0, 'failed_with_coupon' => 0];
        $legacyStatuses = [...array_keys(self::STATUS_MAP), 'refunded'];
        $afterId = 0;

        do {
            $rows = $this->legacy->rowsNeedingMapping($legacyStatuses, $afterId, self::CHUNK);

            DB::transaction(function () use ($rows, $dryRun, &$report): void {
                foreach ($rows as $row) {
                    $this->mapRow($row, $dryRun, $report);
                }
            });

            $afterId = (int) ($rows->last()->id ?? $afterId);
        } while ($rows->count() === self::CHUNK);

        ksort($report['mappings']);

        return $report;
    }

    /**
     * @param  array{mappings: array<string, int>, skipped: int, failed_with_coupon: int}  $report
     */
    private function mapRow(object $row, bool $dryRun, array &$report): void
    {
        [$status, $payment] = $this->target($row);

        if ($status === $row->status && $payment === $row->payment_status) {
            return;
        }

        $changes = ['status' => $status, 'payment_status' => $payment];

        if ($row->status === 'payment_failed') {
            $changes['expired_at'] = $row->updated_at;
            $report['failed_with_coupon'] += $this->legacy->couponRedemptionCount((int) $row->id) > 0 ? 1 : 0;
        }

        $key = "{$row->status}/{$row->payment_status} -> {$status}/{$payment}";

        if (! $dryRun && ! $this->legacy->updateIfUnchanged((int) $row->id, $row->status, $row->payment_status, $changes)) {
            $report['skipped']++;

            return;
        }

        $report['mappings'][$key] = ($report['mappings'][$key] ?? 0) + 1;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function target(object $row): array
    {
        $status = match ($row->status) {
            'refunded' => $row->rejected_at !== null ? 'rejected' : 'cancelled',
            default => self::STATUS_MAP[$row->status] ?? $row->status,
        };

        $payment = match (true) {
            $row->status === 'paid' => 'paid',
            $row->status === 'payment_failed' => 'failed',
            $row->status === 'refunded', $row->payment_status === 'refunded' => $this->refundState((int) $row->id),
            default => $row->payment_status,
        };

        return [$status, $payment];
    }

    private function refundState(int $orderId): string
    {
        $summary = $this->legacy->refundSummary($orderId);

        return match (true) {
            $summary['paid_paise'] > 0 && $summary['processed_paise'] >= $summary['paid_paise'] => 'refunded',
            $summary['processed_paise'] > 0 => 'partially_refunded',
            default => 'refund_pending',
        };
    }
}
