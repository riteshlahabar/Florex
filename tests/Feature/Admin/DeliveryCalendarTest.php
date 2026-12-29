<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Dates;
use Florex\Admin\Enums\AdminRole;
use Florex\Delivery\Http\Livewire\Admin\BlackoutDatesTable;
use Florex\Delivery\Models\DeliveryBlackoutDate;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\SlotBooking;
use Florex\Delivery\Repositories\BlackoutDateRepository;
use Florex\Orders\Http\Livewire\Admin\OrdersTable;
use Florex\Orders\Models\Order;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/**
 * The delivery calendar and blackout dates.
 */
class DeliveryCalendarTest extends AdminTestCase
{
    public function test_the_calendar_shows_each_slots_load_and_level(): void
    {
        $this->setSettings(['delivery.near_full_percent' => '80']);
        $date = Dates::today()->addDays(3);
        $morning = DeliverySlot::factory()->withCapacity(10)->create(['label' => 'Morning']);
        $evening = DeliverySlot::factory()->withCapacity(2)->create(['label' => 'Evening']);
        SlotBooking::query()->create(['date' => $date->format('Y-m-d'), 'delivery_slot_id' => $morning->id, 'booked_count' => 8]);
        SlotBooking::query()->create(['date' => $date->format('Y-m-d'), 'delivery_slot_id' => $evening->id, 'booked_count' => 2]);

        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.delivery.calendar', ['month' => $date->format('Y-m')]))
            ->assertOk()
            ->assertSee($date->format('F Y'))
            ->assertSee('title="Morning - nearly full"', false)
            ->assertSee('Morning: 8/10')
            ->assertSee('title="Evening - full"', false);
    }

    public function test_a_nonsense_month_falls_back_to_this_month(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.delivery.calendar', ['month' => '2027-13']))
            ->assertOk()
            ->assertSee(Dates::today()->format('F Y'));
    }

    public function test_blacking_out_a_date_closes_it_and_reports_booked_orders(): void
    {
        $date = Dates::today()->addDays(5);
        $slot = DeliverySlot::factory()->withCapacity(5)->create();
        SlotBooking::query()->create(['date' => $date->format('Y-m-d'), 'delivery_slot_id' => $slot->id, 'booked_count' => 3]);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.blackouts.store'), ['date' => Dates::date($date), 'reason' => 'Diwali'])
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, '3 orders are already booked'));

        $this->assertTrue(app(BlackoutDateRepository::class)->isBlackedOut($date));
        $this->assertSame(3, SlotBooking::query()->value('booked_count'));
    }

    public function test_a_date_in_the_wrong_format_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.blackouts.store'), ['date' => '2027-02-14'])
            ->assertSessionHasErrors('date');

        $this->assertSame(0, DeliveryBlackoutDate::query()->count());
    }

    public function test_a_blackout_can_be_removed(): void
    {
        $blackout = DeliveryBlackoutDate::query()->create(['date' => Dates::today()->addDays(2)->format('Y-m-d'), 'reason' => 'Holi']);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.delivery.blackouts.destroy', $blackout))
            ->assertRedirect();

        $this->assertSame(0, DeliveryBlackoutDate::query()->count());
    }

    public function test_blackouts_import_and_export(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'blk').'.csv';
        file_put_contents($path, "Date,Reason\n14-02-2027,Valentine's stock-take\n02-11-2027,\n");

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.blackouts.import'), ['file' => new UploadedFile($path, 'b.csv', null, null, true)])
            ->assertSessionHas('status', 'Imported 2 rows.');

        $this->assertSame(2, DeliveryBlackoutDate::query()->count());

        Livewire::actingAs($this->admin())->test(BlackoutDatesTable::class)
            ->set('filters.when', '')
            ->assertSee('14-02-2027')
            ->call('export', 'xlsx')
            ->assertFileDownloaded();
    }

    public function test_the_orders_list_filters_by_delivery_date(): void
    {
        $wanted = $this->queuedOrder();
        $other = $this->queuedOrder();
        $other->forceFill(['delivery_date' => $wanted->delivery_date->addDay()])->save();

        Livewire::actingAs($this->admin())->test(OrdersTable::class)
            ->set('filters.delivery_from', $wanted->delivery_date->format('d-m-Y'))
            ->set('filters.delivery_to', $wanted->delivery_date->format('d-m-Y'))
            ->assertSee($wanted->order_number)
            ->assertDontSee($other->order_number);

        $this->assertInstanceOf(Order::class, $wanted);
    }

    public function test_content_editors_cannot_reach_the_calendar(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->get(route('admin.delivery.calendar'))
            ->assertForbidden();
    }
}
