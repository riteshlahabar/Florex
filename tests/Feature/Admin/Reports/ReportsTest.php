<?php

declare(strict_types=1);

namespace Tests\Feature\Admin\Reports;

use App\Support\Dates;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Http\Livewire\Admin\InventoryReport;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Http\Livewire\Admin\CustomersReport;
use Florex\Offers\Http\Livewire\Admin\CouponsReport;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Http\Livewire\Admin\DeliveriesReport;
use Florex\Orders\Http\Livewire\Admin\OrdersReport;
use Florex\Orders\Http\Livewire\Admin\ProductsReport;
use Florex\Orders\Http\Livewire\Admin\SalesReport;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderItem;
use Florex\Payments\Http\Livewire\Admin\PaymentsReport;
use Florex\Payments\Models\Payment;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Admin\AdminTestCase;

/**
 * The reports: who may open which, that every grouping, sort and export runs, and
 * that the figures follow SaleRule.
 */
class ReportsTest extends AdminTestCase
{
    private const array REPORTS = [
        'sales' => SalesReport::class,
        'orders' => OrdersReport::class,
        'customers' => CustomersReport::class,
        'products' => ProductsReport::class,
        'inventory' => InventoryReport::class,
        'payments' => PaymentsReport::class,
        'coupons' => CouponsReport::class,
        'delivery' => DeliveriesReport::class,
    ];

    /**
     * @return array<string, array{AdminRole, array<int, string>}>
     */
    public static function roles(): array
    {
        return [
            'super admin' => [AdminRole::SuperAdmin, array_keys(self::REPORTS)],
            'manager' => [AdminRole::Manager, array_keys(self::REPORTS)],
            'finance' => [AdminRole::FinanceManager, ['sales', 'orders', 'payments']],
            'catalogue' => [AdminRole::CatalogueManager, ['products', 'inventory']],
            'support' => [AdminRole::CustomerSupport, ['orders', 'customers']],
            'content editor' => [AdminRole::ContentEditor, []],
        ];
    }

    /**
     * @param  array<int, string>  $allowed
     */
    #[DataProvider('roles')]
    public function test_a_role_opens_only_its_own_reports(AdminRole $role, array $allowed): void
    {
        $this->actingAs($this->admin($role), 'admin');

        foreach (self::REPORTS as $name => $component) {
            $status = in_array($name, $allowed, true) ? 200 : 403;

            $this->get(route("admin.reports.{$name}"))->assertStatus($status);
            Livewire::test($component)->assertStatus($status);
        }
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $this->get(route('admin.reports.sales'))->assertRedirect(route('admin.login'));
    }

    public function test_every_grouping_and_every_sort_runs(): void
    {
        $this->order(100000);
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');

        foreach (self::REPORTS as $name => $component) {
            foreach ($this->groupings($component) as $by) {
                $filters = $by === '' ? [] : ['by' => $by];
                $table = Livewire::test($component)->set('filters', $filters)->assertOk();

                foreach ($table->viewData('columns') as $column) {
                    if ($column->isSortable()) {
                        $table->call('sortBy', $column->key)->assertOk();
                    }
                }
            }
        }
    }

    public function test_sales_leave_out_unpaid_test_and_returned_orders(): void
    {
        $this->order(100000);
        $this->order(50000);
        $this->order(70000, ['payment_status' => PaymentStatus::Pending]);
        $this->order(30000, ['status' => OrderStatus::Cancelled, 'payment_status' => PaymentStatus::RefundPending]);
        $test = $this->order(90000);
        Payment::factory()->verified()->create(['order_id' => $test->id, 'method' => Payment::METHOD_TEST]);

        $this->actingAs($this->admin(), 'admin');

        $totals = Livewire::test(SalesReport::class)->viewData('totals');
        $this->assertSame(2, $totals['Sales']);
        $this->assertSame(150000, $totals['Total sales']->paise);
        $this->assertSame(75000, $totals['Average order']->paise);
        $this->assertSame(30000, $totals['Paid and given back']->paise);

        $totals = Livewire::test(SalesReport::class)->set('filters.kind', 'test')->viewData('totals');
        $this->assertSame(1, $totals['Sales']);
        $this->assertSame(90000, $totals['Total sales']->paise);
    }

    public function test_the_first_and_last_minute_of_a_range_count(): void
    {
        $day = Dates::today()->subDays(5);
        $this->order(10000, ['placed_at' => $day->setTime(0, 0)]);
        $this->order(20000, ['placed_at' => $day->setTime(23, 59, 59)]);
        $this->order(40000, ['placed_at' => $day->addDay()->setTime(0, 0)]);
        $this->order(80000, ['placed_at' => $day->subDay()->setTime(23, 59, 59)]);

        $this->actingAs($this->admin(), 'admin');

        $typed = (string) Dates::date($day);
        $totals = Livewire::test(SalesReport::class)->set('filters', ['from' => $typed, 'to' => $typed])->viewData('totals');
        $this->assertSame(30000, $totals['Total sales']->paise);
    }

    public function test_nonsense_in_the_filters_does_not_break_a_report(): void
    {
        $this->actingAs($this->admin(), 'admin');

        foreach (["' or 1=1 --", ['x'], '99-99-9999'] as $value) {
            Livewire::test(SalesReport::class)
                ->set('filters', ['from' => $value, 'to' => $value, 'by' => $value, 'kind' => $value])
                ->assertOk();
        }
    }

    public function test_products_are_added_up_and_support_sees_no_money(): void
    {
        $variant = ProductVariant::factory()->create(['product_id' => $this->product()->id]);

        foreach ([2, 3] as $quantity) {
            OrderItem::query()->create([
                'order_id' => $this->order(100000)->id, 'product_variant_id' => $variant->id,
                'product_name' => 'Old name', 'variant_name' => 'x', 'sku' => 'x', 'quantity' => $quantity,
                'unit_price_paise' => 1000, 'line_total_paise' => 1000 * $quantity, 'tax_rate_bp' => 0, 'tax_paise' => 0,
            ]);
        }

        $this->actingAs($this->admin(), 'admin');
        $totals = Livewire::test(ProductsReport::class)->assertSee('Red Roses Bunch')->viewData('totals');
        $this->assertSame(5, $totals['Quantity sold']);
        $this->assertSame(5000, $totals['Items value']->paise);

        $this->actingAs($this->admin(AdminRole::CatalogueManager), 'admin');
        $this->assertArrayNotHasKey('Items value', Livewire::test(ProductsReport::class)->viewData('totals'));

        $this->actingAs($this->admin(AdminRole::CustomerSupport), 'admin');
        $this->assertArrayNotHasKey('Spent', Livewire::test(CustomersReport::class)->viewData('totals'));
    }

    public function test_a_variant_below_its_minimum_quantity_is_out_of_stock_in_the_report(): void
    {
        $product = $this->product();
        ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'Too few', 'stock' => 8, 'reserved_stock' => 0, 'min_quantity' => 10]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'name' => 'Plenty', 'stock' => 500, 'reserved_stock' => 0, 'min_quantity' => 10]);

        $this->actingAs($this->admin(), 'admin');

        Livewire::test(InventoryReport::class)->set('filters.level', 'out_of_stock')->assertSee('Too few')->assertDontSee('Plenty');
        Livewire::test(InventoryReport::class)->set('filters.level', 'in_stock')->assertSee('Plenty')->assertDontSee('Too few');
    }

    public function test_each_report_exports_in_the_three_formats(): void
    {
        $this->order(100000);
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');

        foreach (self::REPORTS as $component) {
            foreach (['csv', 'xlsx', 'xls'] as $format) {
                Livewire::test($component)->call('export', $format)->assertFileDownloaded();
            }
        }
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function order(int $totalPaise, array $values = []): Order
    {
        $order = Order::factory()->confirmed()->create();
        $order->forceFill(['total_paise' => $totalPaise, ...$values])->save();

        return $order;
    }

    /**
     * @param  class-string  $component
     * @return array<int, string>
     */
    private function groupings(string $component): array
    {
        $options = Livewire::test($component)->viewData('filterOptions');

        return array_map(strval(...), array_keys($options['by']['options'] ?? ['' => '']));
    }
}
