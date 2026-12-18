<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Dates;
use Florex\Delivery\Actions\DeleteSlotAction;
use Florex\Delivery\Http\Livewire\Admin\SlotsTable;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Support\SlotTimes;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use ReflectionMethod;

/**
 * Delivery > Slots: the Add / Edit form (Dates From - To, Time From - To,
 * Capacity), the label made from the times, and each row's switch, edit and
 * guarded delete.
 */
class SlotDateRangeAdminTest extends AdminTestCase
{
    public function test_a_slot_with_a_date_range_is_stored_with_its_dates(): void
    {
        $from = Dates::today()->addDays(5);
        $until = Dates::today()->addDays(9);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.slots.store'), $this->form([
                'available_from' => Dates::date($from), 'available_until' => Dates::date($until),
            ]))
            ->assertSessionHasNoErrors();

        $slot = DeliverySlot::query()->sole();
        $this->assertSame($from->format('Y-m-d'), $slot->available_from?->format('Y-m-d'));
        $this->assertSame($until->format('Y-m-d'), $slot->available_until?->format('Y-m-d'));
        $this->assertTrue($slot->is_active);
    }

    public function test_a_slot_without_dates_runs_every_day(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.slots.store'), $this->form())
            ->assertSessionHasNoErrors();

        $slot = DeliverySlot::query()->sole();
        $this->assertNull($slot->available_from);
        $this->assertNull($slot->available_until);

        Livewire::actingAs($this->admin())->test(SlotsTable::class)->assertSee('Every day');
    }

    public function test_a_to_date_before_the_from_date_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.slots.store'), $this->form([
                'available_from' => Dates::date(Dates::today()->addDays(9)),
                'available_until' => Dates::date(Dates::today()->addDays(5)),
            ]))
            ->assertSessionHasErrors(['available_until' => 'The To date must be on or after the From date.']);

        $this->assertSame(0, DeliverySlot::query()->count());
    }

    public function test_a_from_date_in_the_past_is_refused_when_adding(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.slots.store'), $this->form([
                'available_from' => Dates::date(Dates::today()->subDay()),
            ]))
            ->assertSessionHasErrors(['available_from' => 'The From date cannot be in the past.']);

        $this->assertSame(0, DeliverySlot::query()->count());
    }

    public function test_a_to_time_before_the_from_time_is_refused(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.slots.store'), $this->form(['start_time' => '14:00', 'end_time' => '09:00']))
            ->assertSessionHasErrors(['end_time' => 'The To time must be after the From time.']);
    }

    public function test_the_label_and_order_are_made_from_the_times(): void
    {
        $this->assertSame('9 AM - 12 PM', SlotTimes::label('09:00', '12:00'));
        $this->assertSame('9:30 AM - 1 PM', SlotTimes::label('09:30:00', '13:00:00'));
        $this->assertSame('12 AM - 12:15 AM', SlotTimes::label('00:00', '00:15'));

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.slots.store'), $this->form(['start_time' => '15:00', 'end_time' => '18:30', 'label' => 'Ignored']))
            ->assertSessionHasNoErrors();

        $slot = DeliverySlot::query()->sole();
        $this->assertSame('3 PM - 6:30 PM', $slot->label);
        $this->assertSame(900, $slot->sort_order);
    }

    public function test_the_edit_form_shows_and_saves_the_dates(): void
    {
        $slot = DeliverySlot::factory()->create();
        $from = Dates::today()->addDays(2);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.delivery.slots.edit', $slot))
            ->assertOk()
            ->assertSee('name="available_from"', false)
            ->assertSee('name="available_until"', false);

        $this->patch(route('admin.delivery.slots.update', $slot), $this->form([
            'available_from' => Dates::date($from), 'start_time' => '10:00', 'end_time' => '13:00', 'capacity' => '7',
        ]))->assertRedirect(route('admin.delivery.slots'));

        $slot->refresh();
        $this->assertSame($from->format('Y-m-d'), $slot->available_from?->format('Y-m-d'));
        $this->assertNull($slot->available_until);
        $this->assertSame('10 AM - 1 PM', $slot->label);
        $this->assertSame(7, $slot->capacity);

        $this->get(route('admin.delivery.slots.edit', $slot))->assertSee('value="'.Dates::date($from).'"', false);
    }

    public function test_each_row_has_a_switch_edit_and_delete_and_no_close_button(): void
    {
        $slot = DeliverySlot::factory()->create();

        Livewire::actingAs($this->admin())->test(SlotsTable::class)
            ->assertSee(route('admin.delivery.slots.toggle', $slot))
            ->assertSee(route('admin.delivery.slots.edit', $slot))
            ->assertSee(route('admin.delivery.slots.destroy', $slot))
            ->assertSee('Active')
            ->assertDontSee('Reopen');

        $this->actingAs($this->admin(), 'admin')->post(route('admin.delivery.slots.toggle', $slot))->assertRedirect();
        $this->assertFalse($slot->fresh()?->is_active);
    }

    public function test_a_slot_no_order_uses_can_be_deleted(): void
    {
        $slot = DeliverySlot::factory()->create();

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.delivery.slots.destroy', $slot))
            ->assertRedirect(route('admin.delivery.slots'));

        $this->assertNull($slot->fresh());
    }

    public function test_a_slot_an_order_uses_cannot_be_deleted(): void
    {
        $order = $this->queuedOrder();

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.delivery.slots.destroy', $order->delivery_slot_id))
            ->assertSessionHasErrors(['delete' => DeleteSlotAction::IN_USE]);

        $this->assertNotNull(DeliverySlot::query()->find($order->delivery_slot_id));
    }

    public function test_import_and_export_carry_the_date_columns(): void
    {
        $from = Dates::date(Dates::today()->addDays(3));
        $until = Dates::date(Dates::today()->addDays(6));

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.delivery.slots.import'), ['file' => $this->csv([
                implode(',', SlotsTable::HEADINGS),
                ",{$from},{$until},09:00,12:00,10,Active",
                ',,,09:00,12:00,20,Active',
            ])])
            ->assertSessionHas('status', 'Imported 2 rows.');

        // Same times on two ranges are two slots.
        $this->assertSame(2, DeliverySlot::query()->count());
        $ranged = DeliverySlot::query()->whereNotNull('available_from')->sole();
        $this->assertSame(10, $ranged->capacity);

        // Importing the same row again updates it rather than adding one.
        $this->post(route('admin.delivery.slots.import'), ['file' => $this->csv([
            implode(',', SlotsTable::HEADINGS),
            ",{$from},{$until},09:00,12:00,15,Active",
        ])])->assertSessionHas('status', 'Imported 1 row.');
        $this->assertSame(2, DeliverySlot::query()->count());
        $this->assertSame(15, $ranged->fresh()?->capacity);

        $row = (new ReflectionMethod(SlotsTable::class, 'exportRow'))->invoke(new SlotsTable, $ranged->fresh());
        $this->assertSame(['9 AM - 12 PM', $from, $until, '09:00', '12:00', 15, 'Active'], $row);

        $this->post(route('admin.delivery.slots.import'), ['file' => $this->csv([
            implode(',', SlotsTable::HEADINGS),
            ",{$until},{$from},09:00,12:00,5,",
        ])])->assertSessionHasErrors();
    }

    /**
     * @param  array<string, string|null>  $overrides
     * @return array<string, string|null>
     */
    private function form(array $overrides = []): array
    {
        return ['start_time' => '09:00', 'end_time' => '12:00', 'capacity' => '8', 'available_from' => '', 'available_until' => '', ...$overrides];
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function csv(array $lines): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'slt').'.csv';
        file_put_contents($path, implode("\n", $lines));

        return new UploadedFile($path, 'slots.csv', 'text/csv', null, true);
    }
}
