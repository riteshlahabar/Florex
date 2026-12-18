<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageNotSavedException;
use App\Support\Images\ImageStore;
use App\Support\Images\UploadLimits;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Actions\SaveCategoryAction;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Category;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToWriteFile;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Stored images are under 2 MB. The browser reduces a larger one; these cover
 * what the server says when it could not, and what may live in public/uploads.
 */
class ImageUploadLimitsTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
    }

    public function test_our_limit_sits_below_phps_default_so_our_message_is_the_one_shown(): void
    {
        $this->assertLessThan(2 * 1024 * 1024, ImageStore::MAX_KILOBYTES * 1024);
        $this->assertLessThanOrEqual(ImageStore::MAX_KILOBYTES * 1024, UploadLimits::imageBytes());
    }

    public function test_an_image_just_over_the_limit_is_refused_and_one_at_the_limit_is_saved(): void
    {
        $this->saveCategory(UploadedFile::fake()->image('c.jpg')->size(ImageStore::MAX_KILOBYTES + 1))
            ->assertSessionHasErrors(['image_file' => 'Category image must be under 2 MB. Please choose a smaller photo.']);

        $this->saveCategory(UploadedFile::fake()->image('c.jpg')->size(ImageStore::MAX_KILOBYTES))->assertSessionHasNoErrors();
    }

    public function test_a_file_php_itself_refused_gets_a_message_on_its_own_field(): void
    {
        $this->saveCategory($this->refusedByPhp())->assertSessionHasErrors([
            'image_file' => 'Category image could not be uploaded. It must be under 2 MB - please choose a smaller photo and try again.',
        ]);

        $section = HomeSection::query()->create(['type' => HomeSectionType::CtaStrip, 'config' => [], 'sort_order' => 1]);
        $this->asManager()->patch(route('admin.content.home.update', $section), [
            'image_files' => ['background_image' => $this->refusedByPhp()],
        ])->assertSessionHasErrors([
            'image_files.background_image' => 'The image could not be uploaded. It must be under 2 MB - please choose a smaller photo and try again.',
        ]);
    }

    public function test_a_refused_gallery_photo_shows_its_message_at_its_own_input(): void
    {
        $product = $this->product();
        $edit = route('admin.catalog.products.edit', $product);

        $this->asManager()->from($edit)->followingRedirects()
            ->post(route('admin.catalog.products.images.store', $product), [
                'photo' => $this->refusedByPhp(),
                'photo_kind' => ProductImageKind::GalleryMobile->value,
            ])
            ->assertOk()
            ->assertSee('id="photo-gallery_mobile-error"', false)
            ->assertDontSee('id="photo-gallery_desktop-error"', false);
    }

    public function test_a_form_over_post_max_size_goes_back_with_a_message_not_a_413_or_419(): void
    {
        $from = route('admin.catalog.products.create');

        $this->asManager()->from($from)->followingRedirects()
            ->call('POST', route('admin.catalog.products.store'), server: ['CONTENT_LENGTH' => (string) PHP_INT_MAX])
            ->assertOk()
            ->assertSee('Nothing was saved: the photos were too large to send together.');
    }

    public function test_the_api_still_answers_413_for_an_oversized_body(): void
    {
        $this->call('POST', '/api/v1/content/contact', server: ['CONTENT_LENGTH' => (string) PHP_INT_MAX, 'HTTP_ACCEPT' => 'application/json'])
            ->assertStatus(413);
    }

    #[DataProvider('refusedFiles')]
    public function test_anything_that_is_not_a_real_photo_is_refused(string $name, string $content): void
    {
        // A real file, not UploadedFile::fake(): the fake reports its type from its name.
        $file = tmpfile();
        fwrite($file, $content);

        $this->saveCategory(new UploadedFile(stream_get_meta_data($file)['uri'], $name, 'image/jpeg', null, true))
            ->assertSessionHasErrors('image_file');

        $this->assertSame([], Storage::disk(ImageStore::DISK)->allFiles());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function refusedFiles(): array
    {
        $gif = (string) base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true);

        return [
            'svg' => ['x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            'script named jpg' => ['x.jpg', '<?php echo 1;'],
            'script' => ['x.php', '<?php echo 1;'],
            'real image named php' => ['x.php', $gif],
            'gif' => ['x.gif', $gif],
        ];
    }

    public function test_the_stored_name_is_random_and_never_the_clients(): void
    {
        $path = app(ImageStore::class)->store(UploadedFile::fake()->image('../../shell.php.jpg'), 'products');

        $this->assertMatchesRegularExpression('#^uploads/products/\d{4}/\d{2}/[A-Za-z0-9]{40}\.jpg$#', $path);
    }

    public function test_removing_a_category_image_deletes_its_file_unless_another_record_uses_it(): void
    {
        $path = app(ImageStore::class)->store(UploadedFile::fake()->image('c.jpg'), 'categories');
        $file = substr($path, strlen(ImageStore::PUBLIC_PREFIX));
        [$one, $two] = Category::factory()->count(2)->create(['image' => $path]);

        app(SaveCategoryAction::class)->handle($one, [], removeImage: true);
        Storage::disk(ImageStore::DISK)->assertExists($file);

        app(SaveCategoryAction::class)->handle($two, [], removeImage: true);
        Storage::disk(ImageStore::DISK)->assertMissing($file);
    }

    public function test_an_unwritable_folder_sends_the_form_back_instead_of_an_error_page(): void
    {
        $this->mock(ImageStore::class)->shouldReceive('resolve', 'store')
            ->andThrow(ImageNotSavedException::notWritable(UnableToWriteFile::atLocation('x')));

        $this->saveCategory(UploadedFile::fake()->image('c.jpg'))->assertRedirect()->assertSessionHasErrors('rule')->assertSessionHasInput('name', 'Orchids');
    }

    public function test_every_image_form_says_larger_photos_are_reduced_and_loads_the_script(): void
    {
        foreach ([route('admin.catalog.categories.create'), route('admin.catalog.products.create'),
            route('admin.content.home.create', ['type' => 'hero_slider']), route('admin.offers.collections.create')] as $url) {
            $this->asManager()->get($url)->assertOk()
                ->assertSee('Larger photos are reduced to under 2 MB.')
                ->assertSee('admin/js/image-upload.js', false)
                ->assertSee('data-max-bytes="'.UploadLimits::imageBytes().'"', false)
                ->assertSee('data-max-files="'.UploadLimits::files().'"', false);
        }
    }

    public function test_the_uploads_folder_carries_its_script_guard_through_git(): void
    {
        $this->assertStringContainsString('!.htaccess', (string) file_get_contents(public_path('uploads/.gitignore')));
        $this->assertStringContainsString('RewriteRule !^(?:[^/]+/)*[^/.]+\.(?:jpe?g|png|webp|gif)$ - [F,NC]', (string) file_get_contents(public_path('uploads/.htaccess')));
    }

    public function test_the_api_serves_the_logo_and_section_images_as_absolute_urls(): void
    {
        $this->setSettings(['brand.logo' => 'uploads/settings/a.webp']);
        HomeSection::query()->create([
            'type' => HomeSectionType::CtaStrip, 'sort_order' => 1, 'is_active' => true,
            'config' => ['text' => 'Hello', 'background_image' => 'uploads/home/b.jpg'],
        ]);

        $this->assertSame(asset('uploads/settings/a.webp'), $this->getJson('/api/v1/content/settings')->json('data')['brand.logo']);
        $this->getJson('/api/v1/content/home')->assertOk()
            ->assertJsonFragment(['background_image' => asset('uploads/home/b.jpg')]);
    }

    private function refusedByPhp(): UploadedFile
    {
        return new UploadedFile('', 'big.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);
    }

    private function saveCategory(UploadedFile $image)
    {
        return $this->asManager()->post(route('admin.catalog.categories.store'), ['name' => 'Orchids', 'image_file' => $image, 'is_active' => '1']);
    }

    private function asManager(): static
    {
        return $this->actingAs($this->admin(AdminRole::Manager), 'admin');
    }
}
