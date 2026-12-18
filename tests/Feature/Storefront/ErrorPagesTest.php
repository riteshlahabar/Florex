<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

/**
 * The 404 and 500 pages carry the storefront branding, and their wording is
 * the admin's `errors` settings with the seeded text as the fallback.
 */
final class ErrorPagesTest extends StorefrontTestCase
{
    #[Test]
    public function a_missing_page_renders_inside_the_storefront_layout(): void
    {
        $this->get('/no-such-page-anywhere')
            ->assertNotFound()
            ->assertSee('class="header-top"', false)
            ->assertSee('Page not found')
            ->assertSee(route('shop'), false);
    }

    #[Test]
    public function the_not_found_copy_is_admin_editable(): void
    {
        $this->setSettings([
            'errors.not_found_title' => 'Lost among the roses',
            'errors.home_button' => 'Take me home',
        ]);

        $this->get('/no-such-page-anywhere')
            ->assertNotFound()
            ->assertSee('Lost among the roses')
            ->assertSee('Take me home');
    }

    #[Test]
    public function a_server_error_renders_the_branded_page(): void
    {
        config(['app.debug' => false]);
        Route::get('/__boom', fn () => throw new RuntimeException('boom'))->middleware('web');

        $this->get('/__boom')
            ->assertStatus(500)
            ->assertSee('Something went wrong')
            ->assertSee('error-panel', false)
            ->assertDontSee('boom');
    }
}
