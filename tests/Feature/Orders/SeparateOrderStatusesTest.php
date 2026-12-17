<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use Florex\Orders\Actions\SeparateOrderStatusesAction;
use Florex\Orders\Models\Order;
use Florex\Payments\Models\Payment;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Storefront\StorefrontTestCase;

/**
 * The one-off mapping of orders written under the old combined status. Rows
 * are forced to their legacy values through the query builder, because the
 * model's enum cast no longer accepts them.
 */
class SeparateOrderStatusesTest extends StorefrontTestCase
{
    public function test_every_retired_status_maps_to_the_agreed_pair(): void
    {
        $rows = [
            'paid' => $this->legacyOrder('paid', 'paid'),
            'preparing' => $this->legacyOrder('preparing', 'paid'),
            'out' => $this->legacyOrder('out_for_delivery', 'paid'),
            'failed' => $this->legacyOrder('payment_failed', 'failed'),
            'untouched' => $this->legacyOrder('delivered', 'paid'),
        ];

        app(SeparateOrderStatusesAction::class)->handle(false);

        $this->assertState($rows['paid'], 'awaiting_confirmation', 'paid');
        $this->assertState($rows['preparing'], 'processing', 'paid');
        $this->assertState($rows['out'], 'dispatched', 'paid');
        $this->assertState($rows['failed'], 'expired', 'failed');
        $this->assertState($rows['untouched'], 'delivered', 'paid');
        $this->assertNotNull(DB::table('orders')->where('id', $rows['failed'])->value('expired_at'));
    }

    public function test_refunded_is_only_claimed_when_a_processed_refund_covers_it(): void
    {
        $pending = $this->legacyOrder('refunded', 'refunded');
        $this->refund($pending, 50000, 'pending');

        $partial = $this->legacyOrder('cancelled', 'refunded');
        $this->refund($partial, 20000, 'processed');

        $full = $this->legacyOrder('refunded', 'refunded', rejected: true);
        $this->refund($full, 50000, 'processed');

        app(SeparateOrderStatusesAction::class)->handle(false);

        $this->assertState($pending, 'cancelled', 'refund_pending');
        $this->assertState($partial, 'cancelled', 'partially_refunded');
        $this->assertState($full, 'rejected', 'refunded');
    }

    public function test_a_dry_run_reports_and_writes_nothing(): void
    {
        $id = $this->legacyOrder('preparing', 'paid');

        $report = app(SeparateOrderStatusesAction::class)->handle(true);

        $this->assertSame(['preparing/paid -> processing/paid' => 1], $report['mappings']);
        $this->assertState($id, 'preparing', 'paid');
    }

    public function test_a_second_run_changes_nothing(): void
    {
        $this->legacyOrder('out_for_delivery', 'paid');
        app(SeparateOrderStatusesAction::class)->handle(false);

        $report = app(SeparateOrderStatusesAction::class)->handle(false);

        $this->assertSame([], $report['mappings']);
        $this->assertSame(0, $report['skipped']);
    }

    public function test_history_rows_keep_their_retired_values_and_still_display(): void
    {
        $customer = $this->signIn();
        $id = $this->legacyOrder('preparing', 'paid', userId: $customer->id);
        DB::table('order_status_history')->insert([
            'order_id' => $id, 'from_status' => 'paid', 'to_status' => 'preparing',
            'note' => null, 'changed_by' => null, 'changed_by_type' => 'system', 'created_at' => now(),
        ]);
        $this->setSettings(['orders.status_label.preparing' => 'Being prepared']);

        app(SeparateOrderStatusesAction::class)->handle(false);

        $this->assertSame('preparing', DB::table('order_status_history')->where('order_id', $id)->value('to_status'));
        $this->get(route('account.orders.show', Order::query()->findOrFail($id)->order_number))
            ->assertOk()
            ->assertSee('Being prepared');
    }

    public function test_the_command_refuses_a_real_run_without_a_backup(): void
    {
        $id = $this->legacyOrder('preparing', 'paid');

        $this->artisan('florex:orders:separate-statuses')
            ->expectsConfirmation('This rewrites order rows. Is a database backup in place?', 'no')
            ->assertFailed();

        $this->assertState($id, 'preparing', 'paid');
    }

    private function legacyOrder(string $status, string $payment, bool $rejected = false, ?int $userId = null): int
    {
        $order = Order::factory()->create($userId !== null ? ['user_id' => $userId] : []);

        DB::table('orders')->where('id', $order->id)->update([
            'status' => $status,
            'payment_status' => $payment,
            'rejected_at' => $rejected ? now() : null,
        ]);

        return $order->id;
    }

    private function refund(int $orderId, int $amountPaise, string $status): void
    {
        $payment = Payment::factory()->verified()->create(['order_id' => $orderId, 'amount_paise' => 50000]);

        DB::table('refunds')->insert([
            'payment_id' => $payment->id, 'amount_paise' => $amountPaise, 'status' => $status,
            'reason' => 'Test', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function assertState(int $orderId, string $status, string $payment): void
    {
        $row = DB::table('orders')->where('id', $orderId)->first(['status', 'payment_status']);

        $this->assertSame([$status, $payment], [$row->status, $row->payment_status]);
    }
}
