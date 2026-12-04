<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Content\Models\NotificationTemplate;
use Florex\Customers\Models\User;
use Florex\Notifications\Database\Seeders\NotificationTemplateSeeder;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Repositories\NotificationTemplateRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Shared scaffolding for the Phase 5 tests.
 *
 * Templates are seeded per test rather than assumed, because an active template
 * row is what enables a channel - a test that forgot to seed them would prove
 * nothing sends and look like a pass.
 */
abstract class NotificationTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * Every request starts from a forgotten guard, so a token revoked mid-test
     * does not keep working - the same reason ApiTestCase does it.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $headers
     */
    public function json($method, $uri, array $data = [], array $headers = [], $options = 0): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return parent::json($method, $uri, $data, $headers, $options);
    }

    protected function seedTemplates(): void
    {
        $this->seed(NotificationTemplateSeeder::class);

        app(NotificationTemplateRepository::class)->forget();
    }

    /**
     * Deactivate one channel for one event, the way an admin would.
     */
    protected function deactivateTemplate(NotificationEvent $event, NotificationChannel $channel): void
    {
        NotificationTemplate::query()
            ->where('event', $event->value)
            ->where('channel', $channel->value)
            ->update(['is_active' => false]);

        app(NotificationTemplateRepository::class)->forget();
    }

    protected function url(string $path): string
    {
        return '/api/v1/'.ltrim($path, '/');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{0: User, 1: string}
     */
    protected function customerWithToken(array $attributes = []): array
    {
        /** @var User $user */
        $user = User::factory()->create($attributes);

        return [$user, $user->createToken('test')->plainTextToken];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function asCustomer(string $token, string $method, string $path, array $payload = []): TestResponse
    {
        return $this->withHeader('Authorization', 'Bearer '.$token)
            ->json($method, $this->url($path), $payload);
    }

    /**
     * An in-app centre row, written the way DatabaseChannel writes one.
     *
     * @param  array<string, mixed>  $data
     */
    protected function notificationFor(User $user, array $data = [], ?string $readAt = null): DatabaseNotification
    {
        $notification = new DatabaseNotification;

        $notification->forceFill([
            'id' => (string) Str::uuid(),
            'type' => $data['event'] ?? NotificationEvent::OrderConfirmed->value,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->getKey(),
            'data' => [
                'event' => NotificationEvent::OrderConfirmed->value,
                'title' => 'Your FLOREX order is confirmed',
                'body' => 'Order FX10248 will arrive on 12-12-2026.',
                'action' => ['type' => 'order', 'order_number' => 'FX10248'],
                ...$data,
            ],
            'read_at' => $readAt,
        ])->save();

        return $notification;
    }
}
