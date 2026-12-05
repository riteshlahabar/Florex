<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Database\Seeders\DatabaseSeeder;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Shared scaffolding for the storefront tests.
 *
 * These are session-guard tests against Blade, not the API: a failure is a
 * redirect with field errors or a rendered page, never an error envelope.
 *
 * Two deliberate choices:
 *
 * - **Vite is off.** `/public/build` is gitignored, so a fresh checkout that
 *   has not run `npm run build` has no manifest and every view would throw
 *   "Unable to locate file in Vite manifest" - a failure about bundling, not
 *   about the route under test. Asset wiring is not what these prove.
 * - **Nothing is seeded by default.** A test that depends on content states
 *   the rows it needs, so a changed seed value cannot quietly change what the
 *   test proves. `seedStorefront()` is for the one suite whose subject *is*
 *   the seeded install - the route smoke test.
 */
abstract class StorefrontTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * The full fresh-install content set: settings, pages, FAQs, menus, home
     * sections, catalogue, delivery and offers.
     */
    protected function seedStorefront(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * A signed-in customer. Session auth, because that is what every
     * `auth`-guarded storefront route actually reads.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function signIn(array $attributes = []): User
    {
        /** @var User $user */
        $user = User::factory()->create($attributes);

        $this->actingAs($user);

        return $user;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    protected function setSettings(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'test']);
        }

        app(SettingsRepository::class)->forget();
    }
}
