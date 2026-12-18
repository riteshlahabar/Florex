<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\HomeSectionRepository;
use Illuminate\Support\Facades\Storage;

/**
 * Each homepage section row: the Active / Inactive switch, the edit and
 * delete icons, and up / down arrows for the order. The Banners menu is gone.
 */
class HomeSectionRowActionsTest extends AdminTestCase
{
    public function test_each_row_has_the_switch_the_icons_and_the_arrows(): void
    {
        $section = $this->section('Spring');

        $this->asEditor()->get(route('admin.content.home.index'))->assertOk()
            ->assertSee(route('admin.content.home.toggle', $section), false)
            ->assertSee('home-section-active-'.$section->id, false)
            ->assertSee(route('admin.content.home.edit', $section), false)
            ->assertSee(route('admin.content.home.destroy', $section), false)
            ->assertSee(route('admin.content.home.move', [$section, 'up']), false)
            ->assertSee(route('admin.content.home.move', [$section, 'down']), false)
            ->assertDontSee('>Hide<', false);
    }

    public function test_the_switch_turns_a_section_off_and_on_and_the_homepage_follows(): void
    {
        $section = $this->section('Spring');
        app(HomeSectionRepository::class)->activeOrdered();

        $this->asEditor()->post(route('admin.content.home.toggle', $section))->assertSessionHas('status', 'Section hidden from the homepage.');
        $this->assertFalse($section->refresh()->is_active);
        $this->assertCount(0, app(HomeSectionRepository::class)->activeOrdered());

        $this->asEditor()->post(route('admin.content.home.toggle', $section));
        $this->assertTrue($section->refresh()->is_active);
    }

    public function test_the_edit_screen_opens_prefilled(): void
    {
        $section = $this->section('Spring');

        $this->asEditor()->get(route('admin.content.home.edit', $section))->assertOk()->assertSee('value="Spring"', false);
    }

    public function test_delete_removes_the_section_and_its_own_banner_files(): void
    {
        Storage::fake(ImageStore::DISK);
        Storage::disk(ImageStore::DISK)->put('banners/x.jpg', 'x');
        $section = $this->section('Slider', HomeSectionType::HeroSlider);
        Banner::query()->create(['home_section_id' => $section->id, 'image' => 'uploads/banners/x.jpg', 'sort_order' => 0]);

        $this->asEditor()->delete(route('admin.content.home.destroy', $section))
            ->assertRedirect(route('admin.content.home.index'))->assertSessionHas('status', 'Section Slider deleted.');

        $this->assertSame(0, HomeSection::query()->count());
        $this->assertSame(0, Banner::query()->count());
        Storage::disk(ImageStore::DISK)->assertMissing('banners/x.jpg');
    }

    public function test_a_new_section_goes_last_and_the_arrows_move_it(): void
    {
        $first = $this->section('First', order: 0);
        $second = $this->section('Second', order: 0);

        $this->asEditor()->post(route('admin.content.home.store'), [
            'type' => 'rich_text', 'title' => 'Third', 'is_active' => '1', 'config' => ['body' => '<p>Hi</p>'],
        ])->assertSessionHasNoErrors();
        $third = HomeSection::query()->where('title', 'Third')->sole();
        $this->assertSame(1, $third->sort_order, 'After the highest order there is.');

        $this->asEditor()->post(route('admin.content.home.move', [$third, 'up']))->assertSessionHasNoErrors();
        $this->assertSame(['First', 'Third', 'Second'], $this->titlesInOrder());

        $this->asEditor()->post(route('admin.content.home.move', [$first, 'down']));
        $this->assertSame(['Third', 'First', 'Second'], $this->titlesInOrder());

        $this->asEditor()->post(route('admin.content.home.move', [$second, 'down']));
        $this->assertSame(['Third', 'First', 'Second'], $this->titlesInOrder(), 'The last one cannot go lower.');
    }

    public function test_the_banners_menu_and_screen_are_gone(): void
    {
        $routes = collect(config('admin-nav'))->flatMap(fn (array $group): array => array_column($group['items'] ?? [], 'route'));

        $this->assertNotContains('admin.content.banners.index', $routes->all());
        $this->assertContains('admin.content.home.index', $routes->all());
        $this->asEditor()->get('/admin/content/banners')->assertNotFound();
    }

    public function test_a_role_without_the_content_ability_is_refused(): void
    {
        $section = $this->section('Spring');
        $this->actingAs($this->admin(AdminRole::Operations), 'admin');

        $this->get(route('admin.content.home.index'))->assertForbidden();
        $this->get(route('admin.content.home.edit', $section))->assertForbidden();
        $this->post(route('admin.content.home.toggle', $section))->assertForbidden();
        $this->post(route('admin.content.home.move', [$section, 'up']))->assertForbidden();
        $this->delete(route('admin.content.home.destroy', $section))->assertForbidden();
        $this->patch(route('admin.content.home.update', $section), ['title' => 'Hacked'])->assertForbidden();

        $this->assertSame('Spring', $section->refresh()->title);
        $this->assertTrue($section->is_active);
    }

    private function section(string $title, HomeSectionType $type = HomeSectionType::RichText, int $order = 0): HomeSection
    {
        return HomeSection::query()->create([
            'type' => $type, 'title' => $title, 'config' => ['body' => '<p>x</p>'], 'sort_order' => $order, 'is_active' => true,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function titlesInOrder(): array
    {
        return HomeSection::query()->orderBy('sort_order')->orderBy('id')->pluck('title')->all();
    }

    private function asEditor(): static
    {
        return $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin');
    }
}
