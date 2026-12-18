<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Support\Http\TrustedProxies;
use Florex\Customers\Actions\RegisterDeviceTokenAction;
use Florex\Customers\Enums\DevicePlatform;
use Florex\Customers\Models\DeviceToken;
use Florex\Customers\Models\User;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Log;
use Tests\Feature\Admin\AdminTestCase;

/**
 * L6: a Content-Security-Policy that still lets every page's own assets load,
 * and trusted proxies from the environment. L3: device token takeover.
 */
class HeadersAndDevicesTest extends AdminTestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();

        parent::tearDown();
    }

    public function test_pages_carry_a_csp_that_allows_every_asset_they_load(): void
    {
        $pages = [
            fn () => $this->get('/'),
            fn () => $this->get(route('login')),
            fn () => $this->get(route('admin.login')),
            fn () => $this->actingAs($this->admin(), 'admin')->get(route('admin.dashboard')),
        ];

        foreach ($pages as $render) {
            $response = $render()->assertOk();
            $policy = $this->directives((string) $response->headers->get('Content-Security-Policy'));

            $this->assertSame(["'self'"], $policy['frame-ancestors']);
            $this->assertSame(["'none'"], $policy['object-src']);
            $this->assertSame(["'self'"], $policy['base-uri']);

            preg_match_all('/<script[^>]+src="([^"]+)"/i', (string) $response->getContent(), $scripts);
            preg_match_all('/<link[^>]+rel="stylesheet"[^>]*href="([^"]+)"|<link[^>]+href="([^"]+)"[^>]*rel="stylesheet"/i', (string) $response->getContent(), $styles);

            foreach ($scripts[1] as $src) {
                $this->assertAllowed($src, $policy['script-src']);
            }

            foreach (array_filter([...$styles[1], ...$styles[2]]) as $href) {
                $this->assertAllowed($href, $policy['style-src']);
            }
        }
    }

    public function test_trusted_proxies_come_from_the_environment_and_default_to_none(): void
    {
        $this->assertSame([], TrustedProxies::parse(''));
        $this->assertSame(['10.0.0.1', '10.0.0.0/8'], TrustedProxies::parse(' 10.0.0.1 , 10.0.0.0/8 ,'));

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_PROTO' => 'https'])
            ->get('/login')->assertHeaderMissing('Strict-Transport-Security');

        config(['app.trusted_proxies' => '10.0.0.1']);
        TrustedProxies::configure();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_PROTO' => 'https'])
            ->get('/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_a_token_registered_by_a_new_owner_is_re_created_for_them_and_logged(): void
    {
        Log::spy();
        $previous = User::factory()->create();
        $next = User::factory()->create();
        $register = app(RegisterDeviceTokenAction::class);

        $old = $register->handle($previous->id, 'fcm-token-1', DevicePlatform::Android, '1.0.0');
        $new = $register->handle($next->id, 'fcm-token-1', DevicePlatform::Android, '1.0.1');

        $this->assertNotSame($old->id, $new->id);
        $this->assertSame($next->id, $new->user_id);
        $this->assertSame(1, DeviceToken::query()->where('token', 'fcm-token-1')->count());
        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => $context['previous_user_id'] === $previous->id
                && $context['new_user_id'] === $next->id
                && ! in_array('fcm-token-1', $context, true),
        );
    }

    public function test_the_same_owner_re_registering_keeps_its_row_and_logs_nothing(): void
    {
        Log::spy();
        $user = User::factory()->create();
        $register = app(RegisterDeviceTokenAction::class);

        $first = $register->handle($user->id, 'fcm-token-1', DevicePlatform::Android, '1.0.0');
        $second = $register->handle($user->id, 'fcm-token-1', DevicePlatform::Android, '1.0.1');

        $this->assertSame($first->id, $second->id);
        Log::shouldNotHaveReceived('warning');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function directives(string $header): array
    {
        $this->assertNotSame('', $header, 'No Content-Security-Policy header.');
        $directives = [];

        foreach (array_filter(array_map('trim', explode(';', $header))) as $directive) {
            $parts = preg_split('/\s+/', $directive);
            $directives[array_shift($parts)] = $parts;
        }

        return $directives;
    }

    /**
     * @param  array<int, string>  $sources
     */
    private function assertAllowed(string $url, array $sources): void
    {
        $host = parse_url($url, PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if ($host === null || $host === $appHost || $host === 'localhost') {
            $this->assertContains("'self'", $sources);

            return;
        }

        $origin = parse_url($url, PHP_URL_SCHEME).'://'.$host;
        $this->assertTrue(
            in_array($origin, $sources, true) || in_array(parse_url($url, PHP_URL_SCHEME).':', $sources, true),
            "{$url} is blocked by the policy.",
        );
    }
}
