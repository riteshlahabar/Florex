<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Http\Livewire\Admin\ReviewsTable;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Florex\Customers\Models\User;
use Florex\Delivery\Http\Livewire\Admin\PincodesTable;
use Florex\Delivery\Http\Livewire\Admin\SlotsTable;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use Florex\Orders\Http\Livewire\Admin\OrdersTable;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/**
 * The delivery, orders and review lists as Livewire tables: import where a
 * sheet is a sensible way to load the data (PIN codes, slots), export
 * everywhere.
 */
class DeliveryTablesTest extends AdminTestCase
{
    private function csv(array $lines): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'dlv').'.csv';
        file_put_contents($path, implode("\n", $lines));

        return new UploadedFile($path, 'd.csv', null, null, true);
    }

    public function test_pincodes_import_in_rupees_and_match_on_the_pin(): void
    {
        ServicePincode::factory()->create(['pincode' => '422005', 'area_name' => 'Old name']);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.pincodes.import'), ['file' => $this->csv([
                implode(',', PincodesTable::HEADINGS),
                '422005,Gangapur Road,49.50,Active',
                '422013,Pathardi,,Inactive',
            ])])
            ->assertSessionHas('status', 'Imported 2 rows.');

        $updated = ServicePincode::query()->where('pincode', '422005')->firstOrFail();
        $this->assertSame('Gangapur Road', $updated->area_name);
        $this->assertSame(4950, $updated->delivery_charge_paise->paise);

        $added = ServicePincode::query()->where('pincode', '422013')->firstOrFail();
        $this->assertNull($added->delivery_charge_paise);
        $this->assertFalse($added->is_active);
        $this->assertSame(2, ServicePincode::query()->count());
    }

    public function test_a_bad_pin_row_saves_nothing(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.pincodes.import'), ['file' => $this->csv([
                implode(',', PincodesTable::HEADINGS),
                '422005,Gangapur Road,,Active',
                '0123,Nowhere,,Active',
            ])])
            ->assertSessionHasErrors();

        $this->assertSame(0, ServicePincode::query()->count());
    }

    public function test_slots_import_and_refuse_a_window_that_ends_first(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.slots.import'), ['file' => $this->csv([
                implode(',', SlotsTable::HEADINGS),
                'Morning,,,09:00,12:00,20,Active',
                'Evening,,,17:00,20:00,0,Inactive',
            ])])
            ->assertSessionHas('status', 'Imported 2 rows.');

        // The Label column is ignored: it is made from the times.
        $this->assertSame(20, DeliverySlot::query()->where('label', '9 AM - 12 PM')->value('capacity'));

        $this->post(route('admin.delivery.slots.import'), ['file' => $this->csv([
            implode(',', SlotsTable::HEADINGS),
            'Backwards,,,12:00,09:00,5,',
        ])])->assertSessionHasErrors();

        $this->assertSame(2, DeliverySlot::query()->count());
    }

    public function test_each_list_exports_in_every_format(): void
    {
        ServicePincode::factory()->create();
        DeliverySlot::factory()->create();
        $this->queuedOrder();

        foreach ([PincodesTable::class, SlotsTable::class, OrdersTable::class, ReviewsTable::class] as $table) {
            foreach (['csv', 'xlsx', 'xls'] as $format) {
                Livewire::actingAs($this->admin())->test($table)->call('export', $format)->assertFileDownloaded();
            }
        }
    }

    public function test_the_review_list_can_show_published_reviews_to_turn_down(): void
    {
        $published = $this->review('Already published.', ReviewStatus::Approved);
        $this->review('Still waiting.', ReviewStatus::Pending);

        Livewire::actingAs($this->admin())
            ->test(ReviewsTable::class)
            ->assertSee('Still waiting.')
            ->assertDontSee('Already published.')
            ->set('filters.state', 'approved')
            ->assertSee('Already published.')
            ->assertSee(route('admin.reviews.reject', $published));
    }

    private function review(string $body, ReviewStatus $status): Review
    {
        $review = new Review;
        $review->forceFill([
            'product_id' => Product::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'body' => $body,
            'is_verified' => true,
            'status' => $status,
        ])->save();

        return $review;
    }
}
