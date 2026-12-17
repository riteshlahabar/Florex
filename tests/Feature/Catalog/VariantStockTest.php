<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Admin\Models\AdminUser;
use Florex\Catalog\Actions\FlagLowStockAction;
use Florex\Catalog\Actions\SaveProductVariantAction;
use Florex\Catalog\Events\VariantStockLow;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Orders\Actions\ConfirmOrderAction;
use Florex\Orders\Actions\MarkOrderPaidAction;
use Florex\Orders\Actions\RejectOrderAction;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderItem;
use Illuminate\Support\Facades\Event;
use Tests\Feature\DomainTestCase;

/**
 * Variant stock: an indicative count, not a gate.
 *
 * Business rule 5 puts a human between a paid order and a confirmed sale, so
 * this number never refuses an order. It comes down when an order is
 * **confirmed** - the one moment a request becomes a sale - and crossing the
 * low-stock level downwards tells operations once.
 */
class VariantStockTest extends DomainTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([FlagLowStockAction::THRESHOLD_SETTING => '5']);
    }

    public function test_a_variant_starts_with_no_recorded_stock(): void
    {
        $variant = ProductVariant::factory()->withStock(0)->create();

        $this->assertSame(0, $variant->stock);
    }

    public function test_an_admin_edit_that_crosses_the_threshold_downwards_alerts_once(): void
    {
        Event::fake([VariantStockLow::class]);
        $variant = ProductVariant::factory()->withStock(40)->create();

        $this->save($variant, ['stock' => 4]);

        Event::assertDispatchedTimes(VariantStockLow::class, 1);
        Event::assertDispatched(
            VariantStockLow::class,
            fn (VariantStockLow $event): bool => $event->stock === 4 && $event->threshold === 5,
        );
    }

    /**
     * The alert is for *becoming* low, not for being low. Otherwise every
     * later sale of a popular flower would mail operations again.
     */
    public function test_a_variant_already_below_the_threshold_does_not_alert_again(): void
    {
        Event::fake([VariantStockLow::class]);
        $variant = ProductVariant::factory()->withStock(4)->create();

        $this->save($variant, ['stock' => 2]);

        Event::assertNotDispatched(VariantStockLow::class);
    }

    public function test_creating_a_variant_already_low_does_not_alert(): void
    {
        Event::fake([VariantStockLow::class]);

        app(SaveProductVariantAction::class)->handle(
            Product::factory()->create(),
            null,
            ['name' => 'Bunch of 6', 'sku' => 'FLO-TEST-001', 'price_paise' => 49500, 'stock' => 2],
        );

        Event::assertNotDispatched(VariantStockLow::class);
    }

    public function test_restocking_upwards_never_alerts(): void
    {
        Event::fake([VariantStockLow::class]);
        $variant = ProductVariant::factory()->withStock(2)->create();

        $this->save($variant, ['stock' => 60]);

        Event::assertNotDispatched(VariantStockLow::class);
    }

    /**
     * The toggle route posts no stock at all, so an absent field must leave the
     * count alone rather than resetting it to zero.
     */
    public function test_editing_a_variant_without_a_stock_field_leaves_the_count_alone(): void
    {
        $variant = ProductVariant::factory()->withStock(12)->create();

        $this->save($variant, ['is_active' => false]);

        $this->assertSame(12, $variant->refresh()->stock);
    }

    public function test_confirming_an_order_takes_the_sold_quantity_off_stock(): void
    {
        $variant = ProductVariant::factory()->withStock(40)->create();
        $order = $this->awaitingOrderFor([[$variant, 12]]);

        app(ConfirmOrderAction::class)->handle($order, $this->manager());

        $this->assertSame(28, $variant->refresh()->stock);
    }

    public function test_placing_and_paying_spends_no_stock(): void
    {
        $variant = ProductVariant::factory()->withStock(40)->create();
        $this->awaitingOrderFor([[$variant, 12]]);

        // Waiting for a human is a request FLOREX has not accepted yet.
        $this->assertSame(40, $variant->refresh()->stock);
    }

    public function test_a_verified_online_payment_takes_the_stock_once(): void
    {
        $variant = ProductVariant::factory()->withStock(40)->create();
        $order = $this->awaitingOrderFor([[$variant, 12]], Order::factory()->create());

        app(MarkOrderPaidAction::class)->handle($order);
        app(MarkOrderPaidAction::class)->handle($order);

        $this->assertSame(28, $variant->refresh()->stock);
    }

    public function test_rejecting_an_order_spends_no_stock(): void
    {
        $variant = ProductVariant::factory()->withStock(40)->create();
        $order = $this->awaitingOrderFor([[$variant, 12]]);

        app(RejectOrderAction::class)->handle($order, $this->manager(), 'Not available at the market.');

        $this->assertSame(40, $variant->refresh()->stock);
    }

    /**
     * Two lines of the same variant are added together. Assigning instead of
     * summing would charge the stock for one line and forget the other.
     */
    public function test_the_same_variant_on_two_lines_is_summed(): void
    {
        $variant = ProductVariant::factory()->withStock(40)->create();
        $order = $this->awaitingOrderFor([[$variant, 7], [$variant, 5]]);

        app(ConfirmOrderAction::class)->handle($order, $this->manager());

        $this->assertSame(28, $variant->refresh()->stock);
    }

    /**
     * Stock does not gate selling, so a variant can be sold past what was
     * recorded. Zero is the floor - a negative count is a number no screen,
     * export or alert could say anything sensible about.
     */
    public function test_selling_more_than_was_recorded_floors_at_zero(): void
    {
        $variant = ProductVariant::factory()->withStock(3)->create();
        $order = $this->awaitingOrderFor([[$variant, 10]]);

        app(ConfirmOrderAction::class)->handle($order, $this->manager());

        $this->assertSame(0, $variant->refresh()->stock);
    }

    public function test_a_confirmation_that_crosses_the_threshold_alerts(): void
    {
        $variant = ProductVariant::factory()->withStock(8)->create();
        $order = $this->awaitingOrderFor([[$variant, 4]]);

        Event::fake([VariantStockLow::class]);

        app(ConfirmOrderAction::class)->handle($order, $this->manager());

        Event::assertDispatchedTimes(VariantStockLow::class, 1);
    }

    public function test_a_threshold_of_zero_alerts_only_when_a_variant_runs_out(): void
    {
        $this->setSettings([FlagLowStockAction::THRESHOLD_SETTING => '0']);
        Event::fake([VariantStockLow::class]);
        $variant = ProductVariant::factory()->withStock(3)->create();

        $this->save($variant, ['stock' => 1]);
        Event::assertNotDispatched(VariantStockLow::class);

        $this->save($variant, ['stock' => 0]);
        Event::assertDispatchedTimes(VariantStockLow::class, 1);
    }

    private function manager(): int
    {
        return AdminUser::factory()->manager()->create()->id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function save(ProductVariant $variant, array $attributes): ProductVariant
    {
        return app(SaveProductVariantAction::class)->handle($variant->product, $variant, $attributes);
    }

    /**
     * A paid order waiting for a human, with the given variant lines.
     *
     * @param  array<int, array{0: ProductVariant, 1: int}>  $lines
     */
    private function awaitingOrderFor(array $lines, ?Order $order = null): Order
    {
        $order ??= Order::factory()->awaitingConfirmation()->create();

        foreach ($lines as [$variant, $quantity]) {
            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_variant_id' => $variant->id,
                'product_name' => (string) $variant->product->name,
                'variant_name' => (string) $variant->name,
                'sku' => (string) $variant->sku,
                'quantity' => $quantity,
                'unit_price_paise' => $variant->price_paise->paise,
                'line_total_paise' => $variant->price_paise->paise * $quantity,
            ]);
        }

        return $order->load('items');
    }
}
