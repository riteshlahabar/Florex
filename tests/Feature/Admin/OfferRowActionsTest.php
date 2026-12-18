<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Florex\Content\Models\Menu;
use Florex\Content\Models\MenuItem;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Illuminate\Support\Facades\Storage;

/**
 * The offer list's row actions: the Active / Inactive switch, the edit icon
 * and the guarded delete. An offer something on the storefront links to must
 * survive - deleting it would leave that link a 404.
 */
class OfferRowActionsTest extends AdminTestCase
{
    public function test_the_list_shows_the_switch_and_the_edit_and_delete_icons(): void
    {
        $offer = $this->offer('Rose Week');

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.offers.collections.index'))
            ->assertOk()
            ->assertSee(route('admin.offers.collections.toggle', $offer), false)
            ->assertSee(route('admin.offers.collections.edit', $offer), false)
            ->assertSee(route('admin.offers.collections.destroy', $offer), false)
            ->assertSee('offer-active-'.$offer->id, false);
    }

    public function test_the_switch_turns_an_offer_off_and_on_again(): void
    {
        $offer = $this->offer('Rose Week');
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.offers.collections.toggle', $offer))
            ->assertSessionHas('status', 'Rose Week is no longer on the Offers page.');
        $this->assertFalse($offer->refresh()->is_active);

        $this->post(route('admin.offers.collections.toggle', $offer))
            ->assertSessionHas('status', 'Rose Week is back on the Offers page.');
        $this->assertTrue($offer->refresh()->is_active);
    }

    public function test_the_edit_screen_is_prefilled_and_saves(): void
    {
        $offer = $this->offer('Rose Week');
        $this->actingAs($this->admin(), 'admin');

        $this->get(route('admin.offers.collections.edit', $offer))
            ->assertOk()
            ->assertSee('value="Rose Week"', false);

        $this->patch(route('admin.offers.collections.update', $offer), [
            'title' => 'Lily Week', 'selection_type' => 'featured', 'sort_order' => '3', 'is_active' => '1',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.offers.collections.index'));

        $offer->refresh();
        $this->assertSame('Lily Week', $offer->title);
        $this->assertSame(OfferSelectionType::Featured, $offer->selection_type);
        $this->assertSame(3, $offer->sort_order);
    }

    public function test_an_unused_offer_is_deleted_with_its_banner(): void
    {
        Storage::fake(ImageStore::DISK);
        Storage::disk(ImageStore::DISK)->put('offers/rose.jpg', 'image');
        $offer = $this->offer('Rose Week', ['banner' => 'uploads/offers/rose.jpg']);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.offers.collections.destroy', $offer))
            ->assertRedirect(route('admin.offers.collections.index'))
            ->assertSessionHas('status', 'Offer Rose Week deleted.');

        $this->assertSame(0, Offer::query()->count());
        Storage::disk(ImageStore::DISK)->assertMissing('offers/rose.jpg');
    }

    public function test_an_offer_linked_from_the_storefront_is_refused_and_kept(): void
    {
        $offer = $this->offer('Rose Week');
        $menu = Menu::query()->firstOrCreate(['location' => 'header'], ['name' => 'Header']);
        MenuItem::query()->create(['menu_id' => $menu->id, 'label' => 'Roses', 'url' => '/offers/rose-week']);
        Banner::query()->create(['title' => 'Roses', 'image' => 'uploads/banners/x.jpg', 'cta_link' => 'https://florex.test/offers/rose-week?x=1']);
        HomeSection::query()->create(['type' => 'cta_strip', 'config' => ['link' => '/offers/rose-week']]);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.offers.collections.destroy', $offer))
            ->assertSessionHasErrors(['offer' => 'Rose Week cannot be deleted: it is linked from 1 menu item and 1 banner '
                .'and 1 homepage section. Switch it off instead - it leaves the Offers page and its links stay safe to fix later.']);

        $this->assertTrue(Offer::query()->whereKey($offer->id)->exists());
    }

    public function test_a_link_to_a_longer_slug_does_not_block_the_delete(): void
    {
        $offer = $this->offer('Rose');
        $menu = Menu::query()->firstOrCreate(['location' => 'header'], ['name' => 'Header']);
        MenuItem::query()->create(['menu_id' => $menu->id, 'label' => 'Roses', 'url' => '/offers/rose-week']);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.offers.collections.destroy', $offer))
            ->assertSessionHasNoErrors();

        $this->assertFalse(Offer::query()->whereKey($offer->id)->exists());
    }

    public function test_a_role_without_the_offers_ability_cannot_toggle_edit_or_delete(): void
    {
        $offer = $this->offer('Rose Week');
        $this->actingAs($this->admin(AdminRole::Operations), 'admin');

        $this->post(route('admin.offers.collections.toggle', $offer))->assertForbidden();
        $this->get(route('admin.offers.collections.edit', $offer))->assertForbidden();
        $this->delete(route('admin.offers.collections.destroy', $offer))->assertForbidden();

        $this->assertTrue($offer->refresh()->is_active);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function offer(string $title, array $attributes = []): Offer
    {
        return Offer::query()->create($attributes + [
            'title' => $title,
            'slug' => strtolower(str_replace(' ', '-', $title)),
            'selection_type' => OfferSelectionType::Newest,
            'selection_config' => [],
            'is_active' => true,
        ]);
    }
}
