<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Actions\SyncVariantPhotosAction;
use Florex\Catalog\Exceptions\TooManyVariantPhotosException;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/**
 * Up to five photos per variant, saved with the product form: several at
 * once, removed, reordered, and never a sixth by any path.
 */
class VariantPhotosTest extends AdminTestCase
{
    private Product $product;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
        $this->product = Product::factory()->create(['sku' => 'FLO-ROSE-010', 'short_description' => 'Roses.']);
        $this->variant = ProductVariant::factory()->for($this->product)->create(['sku' => 'FLO-ROSE-010-M']);
    }

    public function test_several_photos_are_uploaded_at_once_in_the_order_chosen(): void
    {
        $this->save(['image_files' => $this->photos(3)])->assertSessionHasNoErrors();

        $paths = $this->paths();
        $this->assertCount(3, $paths);
        $this->assertSame([0, 1, 2], $this->variant->images()->pluck('sort_order')->all());
        foreach ($paths as $path) {
            $this->assertStringStartsWith('uploads/variants/', $path);
            Storage::disk(ImageStore::DISK)->assertExists(substr($path, strlen(ImageStore::PUBLIC_PREFIX)));
        }
    }

    public function test_a_sixth_photo_is_refused_with_its_own_message(): void
    {
        $this->save(['image_files' => $this->photos(6)])
            ->assertSessionHasErrors(['variants.0.image_files' => 'A variant can have at most 5 photos.']);

        $this->save(['image_files' => $this->photos(5)])->assertSessionHasNoErrors();
        $this->save(['image_files' => $this->photos(1)])
            ->assertSessionHasErrors(['variants.0.image_files' => 'A variant can have at most 5 photos.']);

        $this->assertCount(5, $this->paths());
        $this->assertCount(5, Storage::disk(ImageStore::DISK)->allFiles());
    }

    public function test_five_kept_photos_save_with_the_placeholder_and_a_sixth_is_refused(): void
    {
        $this->save(['image_files' => $this->photos(5)]);
        $kept = array_map('strval', $this->variant->images()->pluck('id')->all());

        // The page always posts one empty photos[] before the kept ids.
        $this->save(['photos' => ['', ...$kept]])->assertSessionHasNoErrors();
        $this->assertCount(5, $this->paths());

        $this->save(['photos' => ['', ...$kept], 'image_files' => $this->photos(1)])
            ->assertSessionHasErrors(['variants.0.image_files' => 'A variant can have at most 5 photos.']);
        $this->assertCount(5, $this->paths());
    }

    public function test_removing_one_makes_room_for_another(): void
    {
        $this->save(['image_files' => $this->photos(5)]);
        $ids = $this->variant->images()->pluck('id')->all();

        $this->save(['photos' => ['', ...array_slice($ids, 1)], 'image_files' => $this->photos(1)])->assertSessionHasNoErrors();

        $this->assertCount(5, $this->paths());
        $this->assertNotContains($ids[0], $this->variant->images()->pluck('id')->all());
    }

    public function test_a_removed_photo_is_deleted_and_the_rest_close_up(): void
    {
        $this->save(['image_files' => $this->photos(3)]);
        [$first, $second, $third] = $this->variant->images()->get()->all();

        $this->save(['photos' => ['', (string) $second->id, (string) $third->id]])->assertSessionHasNoErrors();

        $this->assertSame([$second->path, $third->path], $this->paths());
        $this->assertSame([0, 1], $this->variant->images()->pluck('sort_order')->all());
        Storage::disk(ImageStore::DISK)->assertMissing(substr($first->path, strlen(ImageStore::PUBLIC_PREFIX)));
    }

    public function test_removing_every_photo_is_possible_and_a_row_without_the_field_keeps_them(): void
    {
        $this->save(['image_files' => $this->photos(2)]);

        $this->save([])->assertSessionHasNoErrors();
        $this->assertCount(2, $this->paths());

        $this->save(['photos' => ['']])->assertSessionHasNoErrors();
        $this->assertSame([], $this->paths());
        $this->assertSame([], Storage::disk(ImageStore::DISK)->allFiles());
    }

    public function test_photos_are_reordered_and_new_ones_go_last(): void
    {
        $this->save(['image_files' => $this->photos(3)]);
        [$a, $b, $c] = $this->variant->images()->get()->all();

        $this->save(['photos' => ['', (string) $c->id, (string) $a->id, (string) $b->id], 'image_files' => $this->photos(1)])
            ->assertSessionHasNoErrors();

        $photos = $this->variant->images()->get();
        $this->assertSame([$c->id, $a->id, $b->id], $photos->take(3)->pluck('id')->all());
        $this->assertSame([0, 1, 2, 3], $photos->pluck('sort_order')->all());
    }

    public function test_another_variants_photo_cannot_be_moved_or_kept(): void
    {
        $other = ProductVariant::factory()->create(['sku' => 'FLO-OTHER-001']);
        $foreign = $other->images()->create(['path' => 'images/t/other.webp', 'sort_order' => 0]);

        $this->save(['photos' => ['', (string) $foreign->id]])->assertSessionHasNoErrors();

        $this->assertSame([], $this->paths());
        $this->assertSame($other->id, $foreign->refresh()->product_variant_id);
    }

    public function test_the_action_refuses_a_sixth_photo_whatever_the_path(): void
    {
        foreach (range(1, 5) as $i) {
            $this->variant->images()->create(['path' => "images/t/{$i}.webp", 'sort_order' => $i]);
        }

        $this->expectException(TooManyVariantPhotosException::class);

        try {
            app(SyncVariantPhotosAction::class)->handle($this->variant, null, $this->photos(1));
        } finally {
            $this->assertCount(5, $this->paths());
            $this->assertSame([], Storage::disk(ImageStore::DISK)->allFiles());
        }
    }

    public function test_a_file_used_elsewhere_is_never_deleted(): void
    {
        $this->save(['image_files' => $this->photos(1)]);
        $path = $this->paths()[0];
        ProductVariant::factory()->create(['sku' => 'FLO-OTHER-002'])->images()->create(['path' => $path, 'sort_order' => 0]);

        $this->save(['photos' => ['']])->assertSessionHasNoErrors();

        Storage::disk(ImageStore::DISK)->assertExists(substr($path, strlen(ImageStore::PUBLIC_PREFIX)));
    }

    public function test_the_edit_page_shows_each_photo_with_remove_and_move(): void
    {
        $this->save(['image_files' => $this->photos(2)]);
        $first = $this->variant->images()->first();

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.catalog.products.edit', $this->product))
            ->assertOk()
            ->assertSee('name="variants[0][photos][]" value="'.$first->id.'"', false)
            ->assertSee('data-photo-move="1"', false)
            ->assertSee('aria-label="Remove this photo"', false)
            ->assertSee('name="variants[0][image_files][]" multiple', false)
            ->assertSee('data-max="5"', false);
    }

    public function test_a_refused_save_asks_for_the_new_photos_again(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.catalog.products.edit', $this->product))
            ->patch(route('admin.catalog.products.update', $this->product), $this->form(['image_files' => $this->photos(2), 'mrp' => '']));

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.catalog.products.edit', $this->product))
            ->assertSee('Please choose this photo again.');
    }

    public function test_guests_and_operations_cannot_save_variant_photos(): void
    {
        $this->patch(route('admin.catalog.products.update', $this->product), $this->form(['image_files' => $this->photos(1)]))
            ->assertRedirect();

        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->patch(route('admin.catalog.products.update', $this->product), $this->form(['image_files' => $this->photos(1)]))
            ->assertForbidden();

        $this->assertSame([], $this->paths());
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function save(array $row): TestResponse
    {
        return $this->actingAs($this->admin(), 'admin')
            ->patch(route('admin.catalog.products.update', $this->product), $this->form($row));
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function form(array $row): array
    {
        return [
            'category_id' => (string) $this->product->category_id, 'name' => $this->product->name,
            'sku' => $this->product->sku, 'short_description' => 'Roses.',
            'variants' => [[
                'id' => (string) $this->variant->id, 'name' => $this->variant->name, 'sku' => $this->variant->sku,
                'price' => '795', 'unit' => 'piece', 'mrp' => '995', ...$row,
            ]],
        ];
    }

    /**
     * @return array<int, UploadedFile>
     */
    private function photos(int $count): array
    {
        return array_map(fn (int $i): UploadedFile => UploadedFile::fake()->image("v{$i}.jpg", 60, 60), range(1, $count));
    }

    /**
     * @return array<int, string>
     */
    private function paths(): array
    {
        return $this->variant->images()->pluck('path')->all();
    }
}
