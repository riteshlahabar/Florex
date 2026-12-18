<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Support\Images\ImageStore;
use Florex\Customers\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The profile photo from the web profile page: upload, replace, remove, with
 * the same rules as the app's /me/avatar, and shown in the header.
 */
class WebProfilePhotoTest extends StorefrontTestCase
{
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
        $this->customer = User::factory()->create(['name' => 'Asha Kulkarni'])->refresh();
        $this->actingAs($this->customer);
    }

    public function test_the_profile_page_offers_an_upload_and_no_remove_without_a_photo(): void
    {
        $this->get(route('account.profile'))
            ->assertOk()
            ->assertSee('action="'.route('account.profile.photo.store').'"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertDontSee('Remove photo');
    }

    public function test_a_photo_is_uploaded_replaced_and_removed(): void
    {
        $this->post(route('account.profile.photo.store'), ['photo' => UploadedFile::fake()->image('me.jpg', 200, 200)])
            ->assertRedirect(route('account.profile'))
            ->assertSessionHasNoErrors();
        $first = (string) $this->customer->refresh()->avatar;
        $this->assertStringStartsWith('uploads/avatars/', $first);

        $this->get(route('account.profile'))
            ->assertSee('Remove photo')
            ->assertSee('<img class="head-avatar" src="'.asset($first).'"', false);

        $this->post(route('account.profile.photo.store'), ['photo' => UploadedFile::fake()->image('new.png', 200, 200)]);
        $second = (string) $this->customer->refresh()->avatar;
        $this->assertNotSame($first, $second);
        Storage::disk(ImageStore::DISK)->assertMissing(substr($first, strlen(ImageStore::PUBLIC_PREFIX)));

        $this->delete(route('account.profile.photo.destroy'))->assertRedirect(route('account.profile'));
        $this->assertNull($this->customer->refresh()->avatar);
        $this->assertSame([], Storage::disk(ImageStore::DISK)->allFiles());
    }

    public function test_a_missing_or_wrong_file_gets_its_own_message(): void
    {
        $this->from(route('account.profile'))->post(route('account.profile.photo.store'), [])
            ->assertRedirect(route('account.profile'))
            ->assertSessionHasErrors(['photo' => 'Choose a Profile photo to upload.']);

        $this->post(route('account.profile.photo.store'), ['photo' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['photo' => 'Profile photo must be an image file.']);

        $this->assertNull($this->customer->refresh()->avatar);
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        auth()->logout();

        $this->post(route('account.profile.photo.store'), ['photo' => UploadedFile::fake()->image('me.jpg')])
            ->assertRedirect(route('login'));
        $this->delete(route('account.profile.photo.destroy'))->assertRedirect(route('login'));
    }
}
