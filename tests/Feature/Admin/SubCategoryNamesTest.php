<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Http\Livewire\Admin\SubCategoriesTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * Roses and Lilies may each have a "Red". Nothing may share a name with a main
 * category, and no screen or sheet may mix the two Reds up.
 */
class SubCategoryNamesTest extends AdminTestCase
{
    private Category $roses;

    private Category $lilies;

    private Category $red;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
        $this->roses = Category::factory()->create(['name' => 'Roses', 'slug' => 'roses']);
        $this->lilies = Category::factory()->create(['name' => 'Lilies', 'slug' => 'lilies']);
        $this->red = Category::factory()->create(['name' => 'Red', 'slug' => 'red', 'parent_id' => $this->roses->id]);
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');
    }

    public function test_the_same_name_is_allowed_under_another_parent_only(): void
    {
        $this->add('Red', $this->lilies)->assertSessionHasNoErrors();
        $this->assertSame('red-2', Category::query()->where('parent_id', $this->lilies->id)->sole()->slug);

        foreach (['RED' => $this->roses, 'red' => $this->lilies, 'Lilies' => $this->roses] as $name => $parent) {
            $this->add($name, $parent)->assertSessionHasErrors('name');
        }

        $this->post(route('admin.catalog.categories.store'), ['name' => 'Red', 'image_file' => UploadedFile::fake()->image('a.jpg')])
            ->assertSessionHasErrors('name');
        $this->assertSame(4, Category::query()->count());
    }

    public function test_moving_one_to_a_parent_that_has_the_name_is_refused(): void
    {
        $other = $this->redLily();
        $update = fn (Category $parent): TestResponse => $this->patch(route('admin.catalog.sub-categories.update', $other),
            ['parent_id' => (string) $parent->id, 'name' => 'Red', 'sort_order' => '3']);

        $update($this->roses)->assertSessionHasErrors('name');
        $this->assertSame($this->lilies->id, $other->refresh()->parent_id);

        $update($this->lilies)->assertSessionHasNoErrors();
        $this->assertSame(3, $other->refresh()->sort_order);
    }

    public function test_an_import_tells_them_apart_by_parent_or_slug(): void
    {
        $this->import("Category,Parent,Order\nRed,Lilies,5\nRed,Roses,7\n")->assertSessionHasNoErrors();
        $this->import("Category,Parent,Order\nred,lilies,6\n")->assertSessionHasErrors('file');
        $this->import("Category,Parent,Order\nRed,Lilies,6\n")->assertSessionHasNoErrors();

        $other = Category::query()->where('parent_id', $this->lilies->id)->sole();
        $this->assertSame([7, 6, 'red-2'], [$this->red->refresh()->sort_order, $other->sort_order, $other->slug]);

        // A slug moves the record, and not onto a name in use there.
        $this->import("Category,Slug,Parent\nRed,red-2,Roses\n")->assertSessionHasErrors('file');
        $this->assertSame($this->lilies->id, $other->refresh()->parent_id);

        Livewire::test(SubCategoriesTable::class)->call('export', 'csv')->assertFileDownloaded();
    }

    public function test_a_categories_import_does_not_take_a_sub_category_for_a_main_one(): void
    {
        $this->redLily();

        $this->import("Category,Parent\nRed,\n", 'categories')->assertSessionHasErrors('file');
        $this->assertSame(0, Category::query()->whereNull('parent_id')->where('name', 'Red')->count());
    }

    public function test_pickers_and_the_shop_say_which_one_is_meant(): void
    {
        foreach ([$this->red, $this->redLily()] as $category) {
            Product::factory()->create(['category_id' => $category->id]);
        }

        $this->get(route('admin.offers.collections.create'))->assertOk()->assertSee('Lilies / Red')->assertSee('Roses / Red');
        $this->get(route('admin.content.home.create', ['type' => 'category_grid']))->assertOk()->assertSee('Lilies / Red');

        foreach (['shop', 'search'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('Lilies / Red')->assertSee('Roses / Red')->assertDontSee('/ Roses');
        }
    }

    private function redLily(): Category
    {
        return Category::factory()->create(['name' => 'Red', 'slug' => 'red-lily', 'parent_id' => $this->lilies->id]);
    }

    private function add(string $name, Category $parent): TestResponse
    {
        return $this->post(route('admin.catalog.sub-categories.store'), [
            'parent_id' => (string) $parent->id, 'name' => $name, 'sort_order' => '0',
            'image_file' => UploadedFile::fake()->image('photo.jpg', 60, 60),
        ]);
    }

    private function import(string $csv, string $screen = 'sub-categories'): TestResponse
    {
        return $this->post(route("admin.catalog.{$screen}.import"), ['file' => UploadedFile::fake()->createWithContent('rows.csv', $csv)]);
    }
}
