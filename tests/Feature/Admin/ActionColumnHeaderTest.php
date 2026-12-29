<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Admin\Column;
use App\Support\Admin\DataTable;
use App\Support\Admin\Reports\ReportTable;
use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Http\Livewire\Admin\AuditLogTable;
use Florex\Catalog\Http\Livewire\Admin\ColoursTable;
use Florex\Catalog\Http\Livewire\Admin\StockMovementsTable;
use Florex\Catalog\Models\Colour;
use Florex\Customers\Http\Livewire\Admin\CustomersTable;
use Florex\Customers\Models\User;
use Florex\Delivery\Http\Livewire\Admin\PincodesTable;
use Florex\Delivery\Models\ServicePincode;
use Florex\Offers\Http\Livewire\Admin\CouponsTable;
use Florex\Offers\Models\Coupon;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use ReflectionMethod;

/**
 * Every admin list ends in a buttons column headed "Action", centred over its
 * icons - and that heading never reaches a spreadsheet.
 */
class ActionColumnHeaderTest extends AdminTestCase
{
    /** Read-only lists: nothing on a row can be acted on. */
    private const array WITHOUT_ACTIONS = [AuditLogTable::class, StockMovementsTable::class];

    public function test_every_table_ends_in_an_unexported_action_column(): void
    {
        $tables = $this->tableClasses();
        $this->assertNotEmpty($tables);

        foreach ($tables as $class) {
            if (in_array($class, self::WITHOUT_ACTIONS, true) || is_subclass_of($class, ReportTable::class)) {
                continue;
            }

            $table = app($class);
            $columns = $this->invokeProtected($table, 'columns');
            $last = end($columns);

            $this->assertInstanceOf(Column::class, $last);
            $this->assertSame('Action', $last->label, "{$class} has no Action header.");
            $this->assertSame('center', $last->align, "{$class}'s Action header is not centred.");
            $this->assertFalse($last->exported);
            $this->assertNotContains('Action', $this->invokeProtected($table, 'exportHeadings'), "{$class} exports an Action column.");
        }
    }

    public function test_the_action_header_renders_on_a_table_in_each_module(): void
    {
        Colour::factory()->create();
        ServicePincode::factory()->create();
        Coupon::factory()->create();
        User::factory()->create();

        foreach ([ColoursTable::class, PincodesTable::class, CouponsTable::class, CustomersTable::class] as $class) {
            Livewire::actingAs($this->admin(AdminRole::Manager))
                ->test($class)
                ->assertSeeHtml('<th scope="col" class="text-center"')
                ->assertSeeInOrder(['<thead class="bg-primary">', 'Action', '</thead>'], false);
        }
    }

    public function test_the_pincode_columns_have_fixed_widths_and_aligned_headers(): void
    {
        ServicePincode::factory()->create();

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(PincodesTable::class)
            ->assertSeeHtml('class="text-end" style="width: 20%;"')
            ->assertSeeHtml('class="text-center" style="width: 17%;"');
    }

    public function test_the_export_has_no_action_column(): void
    {
        ServicePincode::factory()->create();

        $download = Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(PincodesTable::class)
            ->call('export', 'csv')
            ->assertFileDownloaded();

        $csv = (string) base64_decode((string) data_get($download->effects, 'download.content'), true);
        $headings = strtok((string) preg_replace('/^\xEF\xBB\xBF/', '', $csv), "\n");

        $this->assertStringNotContainsString('Action', (string) $headings);
        $this->assertStringContainsString('PIN code', (string) $headings);
    }

    /**
     * @return array<int, class-string<DataTable>>
     */
    private function tableClasses(): array
    {
        $classes = [];

        foreach (File::glob(app_path('Modules/*/Http/Livewire/Admin/*Table.php')) as $path) {
            $module = basename(dirname($path, 4));
            $class = 'Florex\\'.$module.'\\Http\\Livewire\\Admin\\'.basename($path, '.php');

            if (is_subclass_of($class, DataTable::class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }

    private function invokeProtected(object $table, string $method): array
    {
        return (new ReflectionMethod($table, $method))->invoke($table);
    }
}
