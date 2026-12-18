<?php

declare(strict_types=1);

namespace Tests\Feature;

use Florex\Content\Http\Controllers\Api\AppVersionController;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Guards the SOLID/MVC refactor of 18-12-2026: a module reaches another
 * module through that module's Actions, controllers validate through Form
 * Requests, and Blade is handed its values rather than locating services.
 */
class ModuleBoundariesTest extends TestCase
{
    /**
     * Files that once reached into another module's repositories, and the
     * module each belongs to.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function reachIns(): array
    {
        return [
            'mark cash collected' => ['app/Modules/Orders/Actions/MarkCashCollectedAction.php', 'Orders'],
            'record cash refund' => ['app/Modules/Orders/Actions/RecordCashRefundAction.php', 'Orders'],
            'dashboard' => ['app/Modules/Admin/Actions/BuildDashboardAction.php', 'Admin'],
            'sidebar badges' => ['app/Modules/Admin/Support/NavigationBadges.php', 'Admin'],
            'account overview' => ['app/Modules/Customers/Actions/BuildAccountOverviewAction.php', 'Customers'],
            'web checkout' => ['app/Modules/Orders/Http/Controllers/Web/CheckoutController.php', 'Orders'],
        ];
    }

    #[DataProvider('reachIns')]
    public function test_no_other_modules_repository_is_used(string $file, string $module): void
    {
        preg_match_all('/^use Florex\\\\(\w+)\\\\Repositories\\\\/m', $this->source($file), $matches);

        $foreign = array_values(array_diff($matches[1], [$module]));

        $this->assertSame([], $foreign, "{$file} imports another module's repository.");
    }

    public function test_controllers_named_in_the_audit_do_not_validate_or_query_inline(): void
    {
        $this->assertStringNotContainsString('->validate(', $this->source('app/Modules/Orders/Http/Controllers/Admin/OrderActionController.php'));
        $this->assertStringNotContainsString('Repositories\\', $this->source('app/Modules/Admin/Http/Controllers/AuthController.php'));
    }

    public function test_storefront_views_are_handed_the_payment_notice(): void
    {
        foreach (['resources/views/storefront/checkout/index.blade.php', 'resources/views/storefront/livewire/cart-manager.blade.php'] as $view) {
            $this->assertStringNotContainsString('app(', $this->source($view), "{$view} locates a service.");
        }
    }

    public function test_the_version_gate_lives_in_content_at_the_same_url(): void
    {
        $route = Route::getRoutes()->getByName('api.v1.app.version');

        $this->assertNotNull($route);
        $this->assertSame('api/v1/app/version', $route->uri());
        $this->assertSame(AppVersionController::class, $route->getActionName());

        $this->getJson('/api/v1/app/version')->assertOk()->assertJsonStructure(['data' => ['platforms']]);
    }

    private function source(string $file): string
    {
        return (string) file_get_contents(base_path($file));
    }
}
