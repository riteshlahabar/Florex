<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Repositories\ColourRepository;

/**
 * Flower colours - the swatches behind the shop's colour filter.
 *
 * The cache assertions are the point of the Action existing at all:
 * `ColourRepository::active()` is cached forever and the storefront filter *is*
 * that cached list, with no authoritative live read to fall back on. A colour
 * saved without the invalidation is a colour the admin sees and the shop does
 * not.
 */
class ColourAdminTest extends AdminTestCase
{
    public function test_a_manager_can_add_a_colour(): void
    {
        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.colours.store'), [
                'name' => 'Marigold Yellow',
                'hex' => '#F2C230',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $colour = Colour::query()->firstOrFail();

        $this->assertSame('Marigold Yellow', $colour->name);
        // Derived from the name, so staff never have to know what a slug is.
        $this->assertSame('marigold-yellow', $colour->slug);
        // Lowercased on the way in: '#F2C230' and '#f2c230' are one colour.
        $this->assertSame('#f2c230', $colour->hex);
    }

    public function test_two_colours_with_the_same_name_fail_validation_rather_than_the_unique_index(): void
    {
        Colour::factory()->create(['name' => 'Rose Pink', 'slug' => 'rose-pink']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.colours.store'), ['name' => 'Rose Pink', 'hex' => '#b4245c'])
            // Not a 500 from the unique index: the slug is derived before
            // validation, so the collision arrives as a field message.
            ->assertSessionHasErrors('slug');

        $this->assertSame(1, Colour::query()->count());
    }

    public function test_saving_a_colour_clears_the_storefront_filter_cache(): void
    {
        $colours = app(ColourRepository::class);

        $colours->active();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.colours.store'), ['name' => 'Ivory', 'hex' => '#fffff0']);

        // Read again: a stale cache would answer with the empty list it warmed.
        $this->assertTrue($colours->active()->contains(fn (Colour $colour): bool => $colour->name === 'Ivory'));
    }

    public function test_renaming_a_colour_cannot_switch_it_off(): void
    {
        $colour = Colour::factory()->create(['name' => 'Rose Pink', 'is_active' => true]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.colours.update', $colour), [
                // The inline form carries no is_active field - the toggle owns
                // that - so a spread of validated() would read "absent" as
                // false and pull the colour out of the shop filter.
                'name' => 'Rose',
                'hex' => $colour->hex,
                'slug' => $colour->slug,
            ])
            ->assertRedirect();

        $this->assertSame('Rose', $colour->refresh()->name);
        $this->assertSame(true, $colour->is_active);
    }

    public function test_the_toggle_reports_what_it_did_rather_than_the_state_it_left(): void
    {
        $colour = Colour::factory()->create(['name' => 'Rose Pink', 'is_active' => true]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.colours.toggle', $colour))
            ->assertRedirect()
            // Read after the Action refreshes the model, this message would be
            // the opposite of what happened.
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'no longer offered'));

        $this->assertSame(false, $colour->refresh()->is_active);
    }

    public function test_an_invalid_hex_is_refused_with_a_message_naming_the_field(): void
    {
        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.colours.store'), ['name' => 'Nearly', 'hex' => 'b4245c'])
            ->assertSessionHasErrors(['hex' => 'A hex code looks like #b4245c - a hash and six characters.']);
    }

    /**
     * Operations runs the confirmation queue and the delivery calendar. The
     * catalogue is deliberately not theirs - pricing and what is on sale are a
     * manager's call.
     */
    public function test_operations_cannot_reach_the_catalogue(): void
    {
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.catalog.colours.index'))
            ->assertForbidden();

        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->post(route('admin.catalog.colours.store'), ['name' => 'Ivory', 'hex' => '#fffff0'])
            ->assertForbidden();

        $this->assertSame(0, Colour::query()->count());
    }
}
