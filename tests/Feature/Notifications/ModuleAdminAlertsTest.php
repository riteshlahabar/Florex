<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Carbon\CarbonImmutable;
use Florex\Catalog\Actions\SubmitReviewAction;
use Florex\Catalog\Models\Product;
use Florex\Content\Actions\SubmitContactFormAction;
use Florex\Content\Enums\SettingType;
use Florex\Customers\Models\User;
use Florex\Delivery\Actions\ReserveSlotAction;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\NotificationLog;
use Illuminate\Support\Facades\DB;

/**
 * The operations alerts raised by other modules' events: a review waiting
 * for moderation, a contact message, and a slot crossing the near-full
 * threshold. Each alert is told apart by its reference, so the second review
 * is not skipped as a duplicate of the first.
 */
class ModuleAdminAlertsTest extends NotificationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedTemplates();
        $this->configureAlertRecipients('ops@florex.test');
    }

    public function test_each_submitted_review_raises_its_own_alert(): void
    {
        $submit = app(SubmitReviewAction::class);
        $submit->handle(Product::factory()->create(), User::factory()->create(), 5, 'Lovely.');
        $submit->handle(Product::factory()->create(), User::factory()->create(), 4, 'Nice.');

        $this->assertSame(2, $this->alertsFor(NotificationEvent::AdminReviewPending));
    }

    public function test_a_contact_message_raises_an_alert(): void
    {
        app(SubmitContactFormAction::class)->handle('Asha', '9822001100', 'Order support', 'Where is my order?', 'FX10248');

        $this->assertSame(1, $this->alertsFor(NotificationEvent::AdminContactSubmitted));
        $this->assertStringContainsString('|ref:contact:', (string) NotificationLog::query()->value('idempotency_key'));
    }

    public function test_a_slot_alerts_once_when_it_crosses_the_threshold(): void
    {
        $this->setSetting('delivery.near_full_percent', '50', SettingType::Integer);
        $slot = DeliverySlot::factory()->withCapacity(4)->create();
        $date = CarbonImmutable::parse('2026-12-20');

        foreach (range(1, 4) as $ignored) {
            DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));
        }

        // 1 of 4 is under 50%, 2 of 4 crosses it, 3 and 4 are already past it.
        $this->assertSame(1, $this->alertsFor(NotificationEvent::AdminSlotNearCapacity));
    }

    public function test_a_rolled_back_booking_alerts_nobody(): void
    {
        $this->setSetting('delivery.near_full_percent', '50', SettingType::Integer);
        $slot = DeliverySlot::factory()->withCapacity(2)->create();

        try {
            DB::transaction(function () use ($slot): void {
                app(ReserveSlotAction::class)->handle(CarbonImmutable::parse('2026-12-21'), $slot);

                throw new \RuntimeException('payment failed');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame(0, $this->alertsFor(NotificationEvent::AdminSlotNearCapacity));
    }

    private function alertsFor(NotificationEvent $event): int
    {
        return NotificationLog::query()->where('event', $event->value)->count();
    }
}
