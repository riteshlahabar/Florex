<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
use Florex\Content\Models\Page;
use Florex\Offers\Models\Offer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Names are unique, slugs are permanent: a name in use is refused, a name that
 * a rename gave up can be used again, and no rename moves an address.
 */
class RenamedRecordsTest extends AdminTestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function records(): array
    {
        return ['colour' => ['colour'], 'category' => ['category'], 'sub-category' => ['subCategory'],
            'product' => ['product'], 'offer' => ['offer'], 'page' => ['page']];
    }

    #[DataProvider('records')]
    public function test_a_rename_to_a_name_in_use_is_refused_and_the_old_name_becomes_free(string $kind): void
    {
        $field = in_array($kind, ['offer', 'page'], true) ? 'title' : 'name';
        $this->save($kind, 'Crimson')->assertSessionHasNoErrors();
        $this->save($kind, 'Red')->assertSessionHasNoErrors();
        $red = $this->find($kind, $field, 'Red');

        $this->save($kind, 'crimson', $red)->assertSessionHasErrors($field);
        $this->save($kind, 'Red')->assertSessionHasErrors($field);
        $this->assertSame('Red', $red->refresh()->getAttribute($field));

        // Saved again under its own name, then renamed: the address stays.
        $this->save($kind, 'Red', $red)->assertSessionHasNoErrors();
        $this->save($kind, 'Scarlet', $red)->assertSessionHasNoErrors();
        $this->assertSame(['Scarlet', 'red'], [$red->refresh()->getAttribute($field), $red->getAttribute('slug')]);

        $this->save($kind, 'Red')->assertSessionHasNoErrors();
        $this->assertSame('red-2', $this->find($kind, $field, 'Red')->getAttribute('slug'));
    }

    public function test_a_reserved_address_stays_refused_even_when_a_page_holds_it(): void
    {
        $this->save('page', 'Cart')->assertSessionHasErrors('title');

        Page::query()->create(['slug' => 'contact', 'title' => 'Write to us', 'is_published' => true]);
        $this->save('page', 'Contact')->assertSessionHasErrors('title');
        $this->assertSame(1, Page::query()->count());
    }

    public function test_an_old_duplicate_name_can_still_be_edited(): void
    {
        Colour::factory()->create(['name' => 'Red', 'slug' => 'red']);
        $duplicate = Colour::factory()->create(['name' => 'Red', 'slug' => 'ruby', 'hex' => '#aa0000']);

        $this->save('colour', 'Red', $duplicate)->assertSessionHasNoErrors();
        $this->assertSame('#b4245c', $duplicate->refresh()->hex);
    }

    public function test_an_import_without_slugs_follows_the_name_and_never_overwrites_a_renamed_record(): void
    {
        $crimson = Colour::factory()->create(['name' => 'Crimson', 'slug' => 'red', 'hex' => '#990000']);

        $this->import('colours', "Colour,Hex\nCrimson,#aa0000\nRed,#ff0000\n")->assertSessionHasNoErrors();
        $this->assertSame(['Crimson', 'red', '#aa0000'], array_values($crimson->refresh()->only(['name', 'slug', 'hex'])));
        $this->assertSame('#ff0000', Colour::query()->where('slug', 'red-2')->sole()->hex);

        // The same file again updates both and adds nothing.
        $this->import('colours', "Colour,Hex\nCrimson,#aa0000\nRed,#ee0000\n")->assertSessionHasNoErrors();
        $this->assertSame(2, Colour::query()->count());
        $this->assertSame('#ee0000', Colour::query()->where('slug', 'red-2')->sole()->hex);
    }

    public function test_an_import_with_slugs_matches_on_them_and_refuses_a_name_in_use(): void
    {
        Colour::factory()->create(['name' => 'Crimson', 'slug' => 'red', 'hex' => '#990000']);
        Colour::factory()->create(['name' => 'Red', 'slug' => 'red-2', 'hex' => '#ff0000']);

        $this->import('colours', "Colour,Slug,Hex\nCrimson,red,#aa0000\nRed,red-2,#ee0000\n")->assertSessionHasNoErrors();
        $this->assertSame(['#aa0000', '#ee0000'], Colour::query()->orderBy('slug')->pluck('hex')->all());

        $this->import('colours', "Colour,Slug,Hex\nCrimson,red-2,#000000\n")->assertSessionHasErrors('file');
        $this->assertSame('Red', Colour::query()->where('slug', 'red-2')->sole()->name);
    }

    public function test_category_and_page_imports_match_a_renamed_record_by_name(): void
    {
        Category::factory()->create(['name' => 'Garden roses', 'slug' => 'roses', 'sort_order' => 1]);
        Page::query()->create(['slug' => 'about', 'title' => 'Our story', 'is_published' => true]);

        $this->import('categories', "Category,Order\nGarden roses,9\n")->assertSessionHasNoErrors();
        $this->assertSame(['roses' => 9], Category::query()->pluck('sort_order', 'slug')->all());

        $this->import('pages', "Title,Body\nOur story,New text\nAbout,Second\n", 'admin.content.')->assertSessionHasNoErrors();
        $this->assertSame(['about' => 'Our story', 'about-2' => 'About'], Page::query()->orderBy('slug')->pluck('title', 'slug')->all());

        $this->import('pages', "Title\nCart\n", 'admin.content.')->assertSessionHasErrors('file');
    }

    private function save(string $kind, string $name, ?Model $record = null): TestResponse
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('photo.jpg', 60, 60);

        [$route, $fields] = match ($kind) {
            'colour' => ['admin.catalog.colours', ['name' => $name, 'hex' => '#b4245c']],
            'category' => ['admin.catalog.categories', ['name' => $name, 'image_file' => $image]],
            'subCategory' => ['admin.catalog.sub-categories', ['name' => $name, 'image_file' => $image, 'parent_id' => $this->parent()->id]],
            'product' => ['admin.catalog.products', ['name' => $name, 'category_id' => $this->parent()->id, 'short_description' => 'One line.',
                'sku' => $record?->getAttribute('sku') ?? 'FLO-ROSE-'.(Product::query()->count() + 100), 'main_desktop_file' => $image,
                ...($record === null ? ['variants' => [['name' => 'One', 'sku' => 'VAR-'.(Product::query()->count() + 100), 'price' => '95', 'mrp' => '95']]] : [])]],
            'offer' => ['admin.offers.collections', ['title' => $name, 'selection_type' => 'newest']],
            'page' => ['admin.content.pages', ['title' => $name]],
        };

        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');

        return $record === null
            ? $this->post(route("{$route}.store"), $fields)
            : $this->patch(route("{$route}.update", $record), $fields);
    }

    private function parent(): Category
    {
        return Category::query()->firstWhere('slug', 'parent') ?? Category::factory()->create(['name' => 'Parent', 'slug' => 'parent']);
    }

    private function find(string $kind, string $field, string $name): Model
    {
        $model = ['colour' => Colour::class, 'category' => Category::class, 'subCategory' => Category::class,
            'product' => Product::class, 'offer' => Offer::class, 'page' => Page::class][$kind];

        return $model::query()->where($field, $name)->sole();
    }

    private function import(string $screen, string $csv, string $prefix = 'admin.catalog.'): TestResponse
    {
        return $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->post(route("{$prefix}{$screen}.import"), ['file' => UploadedFile::fake()->createWithContent('rows.csv', $csv)]);
    }
}
