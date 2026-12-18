<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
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
            ->assertSessionHasErrors(['name' => 'Another colour already has that name.']);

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
            ->assertSessionHasErrors(['hex' => 'Please pick a colour from the palette.']);
    }

    public function test_the_screens_show_a_palette_and_never_the_slug_or_hex_code(): void
    {
        $colour = Colour::factory()->create(['name' => 'Rose Pink', 'slug' => 'rose-pink', 'hex' => '#b4245c']);
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');

        $this->get(route('admin.catalog.colours.index'))->assertOk()
            ->assertSee('type="color"', false)
            ->assertDontSee('name="slug"', false)
            ->assertDontSee('rose-pink')
            ->assertSee(route('admin.catalog.colours.destroy', $colour), false);
        $this->get(route('admin.catalog.colours.edit', $colour))->assertOk()
            ->assertSee('value="#b4245c"', false)
            ->assertDontSee('name="slug"', false);
    }

    public function test_editing_keeps_the_slug_and_can_switch_the_colour_off(): void
    {
        $colour = Colour::factory()->create(['name' => 'Rose Pink', 'slug' => 'rose-pink', 'is_active' => true]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.colours.update', $colour), ['name' => 'Rose', 'hex' => '#ffffff', 'is_active' => '0'])
            ->assertRedirect(route('admin.catalog.colours.index'));

        $colour->refresh();
        $this->assertSame('rose-pink', $colour->slug);
        $this->assertFalse((bool) $colour->is_active);
    }

    public function test_only_a_colour_no_product_uses_can_be_deleted(): void
    {
        $used = Colour::factory()->create(['name' => 'Red']);
        Product::factory()->create()->colours()->attach($used);
        $unused = Colour::factory()->create(['name' => 'Teal']);
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');

        $this->delete(route('admin.catalog.colours.destroy', $used))
            ->assertSessionHasErrors(['colour' => 'Red cannot be deleted: 1 product uses it. Make it inactive instead.']);
        $this->delete(route('admin.catalog.colours.destroy', $unused))
            ->assertRedirect(route('admin.catalog.colours.index'));

        $this->assertSame([$used->id], Colour::query()->pluck('id')->all());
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
