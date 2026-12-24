<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Support\Images\ImageStore;
use Florex\Customers\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/**
 * The customer's profile photo: POST and DELETE /me/avatar.
 *
 * Both act on the token's owner only, so the IDOR test proves a second
 * customer's photo survives the first customer's calls untouched.
 */
class AvatarEndpointsTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
    }

    public function test_a_customer_can_upload_a_profile_photo(): void
    {
        [$user, $token] = $this->customerWithToken();

        $response = $this->upload($token, UploadedFile::fake()->image('me.jpg', 200, 200))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);

        $path = (string) $user->refresh()->avatar;

        $this->assertStringStartsWith('uploads/avatars/', $path);
        $this->assertStringNotContainsString('me.jpg', $path);
        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($path));
        $response->assertJsonPath('data.avatar_url', asset($path));
    }

    public function test_a_file_that_is_not_jpg_png_or_webp_is_refused(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->upload($token, UploadedFile::fake()->create('me.gif', 50, 'image/gif'))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.photo.0', 'Profile photo must be JPG, PNG or WebP.');

        $this->upload($token, UploadedFile::fake()->create('me.pdf', 50, 'application/pdf'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['photo'], 'error.errors');

        $this->assertNull($user->refresh()->avatar);
    }

    public function test_a_photo_over_2_mb_is_refused(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->upload($token, UploadedFile::fake()->image('big.jpg')->size(ImageStore::MAX_KILOBYTES + 1))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.photo.0', 'Profile photo must be under 2 MB. Please choose a smaller photo.');

        $this->assertNull($user->refresh()->avatar);
    }

    public function test_a_missing_photo_is_refused_with_a_field_message(): void
    {
        [, $token] = $this->customerWithToken();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->post($this->url('me/avatar'), [], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('error.errors.photo.0', 'Choose a Profile photo to upload.');
    }

    public function test_replacing_the_photo_deletes_the_old_file(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->upload($token, UploadedFile::fake()->image('first.jpg'))->assertOk();
        $first = (string) $user->refresh()->avatar;

        $this->upload($token, UploadedFile::fake()->image('second.png'))->assertOk();
        $second = (string) $user->refresh()->avatar;

        $this->assertNotSame($first, $second);
        Storage::disk(ImageStore::DISK)->assertMissing($this->diskPath($first));
        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($second));
    }

    public function test_a_customer_can_remove_their_photo(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->upload($token, UploadedFile::fake()->image('me.jpg'))->assertOk();
        $path = (string) $user->refresh()->avatar;

        $this->asCustomer($token, 'DELETE', 'me/avatar')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.avatar_url', null);

        $this->assertNull($user->refresh()->avatar);
        Storage::disk(ImageStore::DISK)->assertMissing($this->diskPath($path));

        // Removing again is not an error.
        $this->asCustomer($token, 'DELETE', 'me/avatar')->assertOk();
    }

    public function test_a_guest_gets_401(): void
    {
        $this->post($this->url('me/avatar'), ['photo' => UploadedFile::fake()->image('me.jpg')], ['Accept' => 'application/json'])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->json('DELETE', $this->url('me/avatar'))
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->assertSame([], Storage::disk(ImageStore::DISK)->allFiles());
    }

    public function test_one_customer_cannot_change_another_customers_photo(): void
    {
        [$owner, $ownerToken] = $this->customerWithToken();
        [$other, $otherToken] = $this->customerWithToken();

        $this->upload($ownerToken, UploadedFile::fake()->image('owner.jpg'))->assertOk();
        $ownerPath = (string) $owner->refresh()->avatar;

        // A user id in the request is ignored: the token decides whose photo it is.
        $this->upload($otherToken, UploadedFile::fake()->image('other.jpg'), ['user_id' => $owner->id])
            ->assertOk()
            ->assertJsonPath('data.id', $other->id);

        $this->asCustomer($otherToken, 'DELETE', 'me/avatar', ['user_id' => $owner->id])
            ->assertOk()
            ->assertJsonPath('data.id', $other->id);

        $this->assertSame($ownerPath, $owner->refresh()->avatar);
        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($ownerPath));
    }

    public function test_avatar_cannot_be_set_through_the_profile_update(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'PATCH', 'me', ['name' => 'Asha Kulkarni', 'email' => 'asha@example.com', 'avatar' => 'uploads/evil.php'])
            ->assertOk();

        $this->assertNull($user->refresh()->avatar);
    }

    public function test_me_includes_avatar_url(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'GET', 'me')
            ->assertOk()
            ->assertJsonPath('data.avatar_url', null);

        $this->upload($token, UploadedFile::fake()->image('me.webp'))->assertOk();

        $this->asCustomer($token, 'GET', 'me')
            ->assertOk()
            ->assertJsonPath('data.avatar_url', asset((string) $user->refresh()->avatar));
    }

    public function test_uploads_are_throttled_per_customer(): void
    {
        [, $token] = $this->customerWithToken();

        for ($i = 0; $i < 10; $i++) {
            $this->asCustomer($token, 'DELETE', 'me/avatar')->assertOk();
        }

        $this->asCustomer($token, 'DELETE', 'me/avatar')
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function upload(string $token, UploadedFile $photo, array $extra = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token)
            ->post($this->url('me/avatar'), ['photo' => $photo, ...$extra], ['Accept' => 'application/json']);
    }

    private function diskPath(string $publicPath): string
    {
        return substr($publicPath, strlen(ImageStore::PUBLIC_PREFIX));
    }
}
