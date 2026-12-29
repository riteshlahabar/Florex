<?php

declare(strict_types=1);

namespace Tests\Feature\Scope;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Models\AuditLog;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Models\StockMovement;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Tests\Feature\Admin\AdminTestCase;
use Tests\Support\FakeRazorpay;

/**
 * Points 13, 14, 16, 17 and 19 in admin: refunds, stock changes, admin users, the
 * change log, and duplicating or archiving a product.
 */
class StaffAndStockTest extends AdminTestCase
{
    public function test_each_stock_change_is_applied_and_recorded(): void
    {
        $variant = $this->variant(50, 10);
        $url = route('admin.catalog.stock.adjust', $variant);
        $this->actingAs($admin = $this->admin(AdminRole::Operations), 'admin');

        foreach (['received' => 70, 'damaged' => 50, 'written_off' => 30, 'correct_up' => 50, 'correct_down' => 30] as $kind => $expected) {
            $this->post($url, ['adjustment' => $kind, 'quantity' => 20, 'reason' => 'Morning count'])->assertSessionHasNoErrors();
            $this->assertSame($expected, $variant->fresh()?->stock, $kind);
        }

        $this->assertSame(5, StockMovement::query()->where('product_variant_id', $variant->id)->where('admin_user_id', $admin->id)->count());
        $this->get(route('admin.catalog.stock.show', $variant))->assertOk()->assertSee('Morning count');
    }

    public function test_impossible_stock_changes_are_refused(): void
    {
        $variant = $this->variant(50, 10);
        $url = route('admin.catalog.stock.adjust', $variant);
        $this->actingAs($this->admin(), 'admin');

        foreach ([['quantity' => 0], ['quantity' => -5], ['quantity' => 'ten'], ['quantity' => ''], ['reason' => ''], ['adjustment' => 'reserved'],
            ['adjustment' => 'damaged', 'quantity' => 41], ['adjustment' => 'received', 'quantity' => 1000000]] as $bad) {
            $this->post($url, [...['adjustment' => 'received', 'quantity' => 5, 'reason' => 'Count'], ...$bad])->assertSessionHasErrors();
        }

        $this->assertSame(50, $variant->fresh()?->stock);
        $this->actingAs($this->admin(AdminRole::FinanceManager), 'admin')->post($url, ['adjustment' => 'received', 'quantity' => 5, 'reason' => 'Count'])->assertForbidden();
    }

    public function test_money_held_for_a_cancelled_order_goes_back_once(): void
    {
        FakeRazorpay::install();
        $order = Order::factory()->confirmed()->create();
        $order->forceFill(['status' => OrderStatus::Expired])->save();
        $payment = Payment::factory()->verified()->create(['order_id' => $order->id]);
        $url = route('admin.payments.refund', $payment);
        $this->actingAs($admin = $this->admin(AdminRole::FinanceManager), 'admin');

        $this->post($url, ['refund_reason' => ''])->assertSessionHasErrors('refund_reason');
        $this->post($url, ['refund_reason' => 'Paid too late'])->assertSessionHasNoErrors();
        $this->post($url, ['refund_reason' => 'Paid too late']);

        $refund = Refund::query()->where('payment_id', $payment->id)->sole();
        $this->assertSame(79500, $refund->amount_paise->paise);
        $this->assertSame($admin->id, $refund->processed_by);
    }

    public function test_an_order_still_going_or_a_test_payment_is_not_refunded_here(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $going = Payment::factory()->verified()->create(['order_id' => Order::factory()->confirmed()]);
        $delivered = Payment::factory()->verified()->create(['order_id' => Order::factory()->delivered()]);

        foreach ([$going, $delivered] as $payment) {
            $this->post(route('admin.payments.refund', $payment), ['refund_reason' => 'Because']);
        }

        $this->assertSame(0, Refund::query()->count());
    }

    public function test_nobody_locks_the_panel_or_raises_themselves(): void
    {
        $only = $this->admin(AdminRole::SuperAdmin);
        $this->actingAs($only, 'admin');
        $this->post(route('admin.system.users.toggle', $only));
        $this->delete(route('admin.system.users.destroy', $only));
        $this->patch(route('admin.system.users.update', $only), ['name' => 'Me', 'email' => $only->email, 'role' => 'manager']);
        $this->assertTrue($only->fresh()?->is_active);
        $this->assertSame(AdminRole::SuperAdmin, $only->fresh()?->role);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')->get(route('admin.system.users.index'))->assertForbidden();
        $this->post(route('admin.system.users.store'), ['role' => 'super_admin'])->assertForbidden();
    }

    public function test_a_new_admin_is_added_checked_and_logged_without_the_password(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');
        $person = ['name' => 'Ravi', 'email' => 'ravi@florex.test', 'role' => 'finance_manager', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'];

        $this->post(route('admin.system.users.store'), [...$person, 'password_confirmation' => 'other'])->assertSessionHasErrors('password');
        $this->post(route('admin.system.users.store'), [...$person, 'role' => 'owner'])->assertSessionHasErrors('role');
        $this->post(route('admin.system.users.store'), $person)->assertSessionHasNoErrors();
        $this->post(route('admin.system.users.store'), $person)->assertSessionHasErrors('email');

        $ravi = AdminUser::query()->where('email', 'ravi@florex.test')->sole();
        $this->patch(route('admin.system.users.update', $ravi), ['name' => 'Ravi', 'email' => $ravi->email, 'role' => 'finance_manager', 'password' => 'secret-pass-2', 'password_confirmation' => 'secret-pass-2'])->assertSessionHasNoErrors();

        $log = AuditLog::query()->get()->toJson();
        $this->assertStringContainsString('admin_user', $log);
        $this->assertStringNotContainsString('secret-pass', $log);
        $this->assertStringNotContainsString((string) $ravi->fresh()?->password, $log);
    }

    public function test_the_change_log_is_for_the_super_admin_and_cannot_be_changed(): void
    {
        $variant = $this->variant(50, 0);
        $this->actingAs($this->admin(), 'admin')->post(route('admin.catalog.stock.adjust', $variant), ['adjustment' => 'received', 'quantity' => 5, 'reason' => 'Count']);
        $entry = AuditLog::query()->sole();
        $this->assertSame(['50', '55'], [(string) $entry->old_value, (string) $entry->new_value]);
        $this->get(route('admin.system.changes'))->assertForbidden();

        $this->expectException(\LogicException::class);
        $entry->delete();
    }

    public function test_a_product_is_copied_archived_and_brought_back(): void
    {
        $product = $this->product();
        ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 40]);
        $this->actingAs($this->admin(AdminRole::CatalogueManager), 'admin');

        $this->post(route('admin.catalog.products.duplicate', $product))->assertSessionHasNoErrors();
        $copy = Product::query()->whereKeyNot($product->id)->sole();
        $this->assertFalse($copy->is_active);
        $this->assertNotSame($product->slug, $copy->slug);
        $this->assertSame(0, (int) $copy->variants()->sum('stock'));

        $this->post(route('admin.catalog.products.archive', $product))->assertSessionHasNoErrors();
        $this->get('/product/'.$product->slug)->assertNotFound();
        $this->post(route('admin.catalog.products.restore', $product))->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()?->archived_at);
        $this->assertFalse($product->fresh()?->is_active);
    }

    private function variant(int $stock, int $reserved): ProductVariant
    {
        $variant = ProductVariant::factory()->create(['product_id' => $this->product()->id, 'stock' => $stock]);
        $variant->forceFill(['reserved_stock' => $reserved])->save();
        StockMovement::query()->delete();
        AuditLog::query()->toBase()->delete();

        return $variant;
    }
}
