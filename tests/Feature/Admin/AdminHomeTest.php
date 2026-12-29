<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Support\AdminHome;
use Florex\Content\Database\Seeders\ContentMenusSeeder;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Each role starts on a page it may open, and the Menus screen has its link.
 */
class AdminHomeTest extends AdminTestCase
{
    /**
     * @return array<string, array{AdminRole, string}>
     */
    public static function roles(): array
    {
        return [
            'super admin' => [AdminRole::SuperAdmin, 'admin.dashboard'],
            'manager' => [AdminRole::Manager, 'admin.dashboard'],
            'operations' => [AdminRole::Operations, 'admin.dashboard'],
            'content editor' => [AdminRole::ContentEditor, 'admin.content.home.index'],
            'catalogue manager' => [AdminRole::CatalogueManager, 'admin.catalog.products.index'],
            'customer support' => [AdminRole::CustomerSupport, 'admin.dashboard'],
            'finance manager' => [AdminRole::FinanceManager, 'admin.dashboard'],
            'delivery manager' => [AdminRole::DeliveryManager, 'admin.dashboard'],
        ];
    }

    #[DataProvider('roles')]
    public function test_each_role_lands_on_a_page_it_may_open(AdminRole $role, string $route): void
    {
        $this->post(route('admin.login.attempt'), ['email' => $this->admin($role)->email, 'password' => 'password'])
            ->assertRedirect(route($route));

        $this->get(route($route))->assertOk()->assertSee('href="'.route('admin.home').'"', false);
        $this->get(route('admin.home'))->assertRedirect(route($route));
    }

    public function test_every_role_is_covered(): void
    {
        $this->assertCount(count(AdminRole::cases()), self::roles());
    }

    public function test_the_page_asked_for_before_signing_in_is_opened_only_when_the_role_may(): void
    {
        $editor = $this->admin(AdminRole::ContentEditor);
        $credentials = ['email' => $editor->email, 'password' => 'password'];

        // A dashboard bookmark, opened signed out, must not end in a 403.
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.attempt'), $credentials)->assertRedirect(route('admin.content.home.index'));
        $this->post(route('admin.logout'));

        $this->get(route('admin.content.pages.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.login.attempt'), $credentials)->assertRedirect(route('admin.content.pages.index'));
    }

    public function test_only_a_panel_page_the_role_may_open_is_returned_to(): void
    {
        $home = app(AdminHome::class);
        $editor = $this->admin(AdminRole::ContentEditor);
        $landing = route('admin.content.home.index');

        foreach ([null, route('admin.orders.index'), route('admin.content.settings.index'), route('home'), url('/admin/no-such-page'), route('admin.login.attempt').'/x'] as $refused) {
            $this->assertSame($landing, $home->afterLogin($editor, $refused));
        }

        $this->assertSame(route('admin.content.menus.index'), $home->afterLogin($editor, route('admin.content.menus.index')));
        $this->assertSame(route('admin.orders.index'), $home->afterLogin($this->admin(AdminRole::Operations), route('admin.orders.index')));
    }

    public function test_a_message_sent_to_the_panel_home_reaches_the_landing_page(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->withSession(['status' => 'Kept for you.', '_flash' => ['new' => [], 'old' => ['status']]])
            ->followingRedirects()->get(route('admin.home'))
            ->assertOk()->assertSee('Kept for you.');
    }

    public function test_the_panel_home_needs_an_admin(): void
    {
        $this->get(route('admin.home'))->assertRedirect(route('admin.login'));
    }

    public function test_the_menus_screen_is_linked_for_the_roles_that_may_open_it(): void
    {
        $this->seed(ContentMenusSeeder::class);
        $link = 'href="'.route('admin.content.menus.index').'"';

        foreach ([AdminRole::SuperAdmin, AdminRole::Manager, AdminRole::ContentEditor] as $role) {
            $this->actingAs($this->admin($role), 'admin')->get(route('admin.content.home.index'))->assertOk()->assertSee($link, false);
            $this->get(route('admin.content.menus.index'))->assertOk();
        }

        $this->actingAs($this->admin(AdminRole::Operations), 'admin')->get(route('admin.dashboard'))->assertOk()->assertDontSee($link, false);
        $this->get(route('admin.content.menus.index'))->assertForbidden();
    }
}
