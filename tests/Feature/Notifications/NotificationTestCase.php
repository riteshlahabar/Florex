<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Content\Enums\SettingType;
use Florex\Content\Models\NotificationTemplate;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Enums\DevicePlatform;
use Florex\Customers\Models\DeviceToken;
use Florex\Customers\Models\User;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\NotificationRecipient;
use Florex\Notifications\Database\Seeders\NotificationTemplateSeeder;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\NotificationPreference;
use Florex\Notifications\Repositories\NotificationTemplateRepository;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Models\Order;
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

    /**
     * Replace one seeded template, the way an admin editing copy would.
     */
    protected function editTemplate(
        NotificationEvent $event,
        NotificationChannel $channel,
        string $subject,
        string $body,
    ): void {
        NotificationTemplate::query()->updateOrCreate(
            ['event' => $event->value, 'channel' => $channel->value],
            ['subject' => $subject, 'body' => $body, 'is_active' => true],
        );

        app(NotificationTemplateRepository::class)->forget();
    }

    protected function sendFor(NotificationEvent $event, Order $order): void
    {
        app(SendNotificationAction::class)->handle(
            OrderNotificationContext::for($event, $order),
        );
    }

    /**
     * A promotional campaign. Its words come from the campaign itself, not from
     * an order - `offer.campaign` is the one event whose template is a pair of
     * merge variables and nothing else.
     */
    protected function sendCampaign(User $user, string $title, string $message): void
    {
        app(SendNotificationAction::class)->handle(new NotificationContext(
            event: NotificationEvent::OfferCampaign,
            recipient: NotificationRecipient::customer($user),
            variables: ['title' => $title, 'message' => $message],
        ));
    }

    /**
     * A customer every channel can actually reach: an email address and one
     * registered handset. The factory leaves `email` null, because email is
     * optional on a FLOREX account - the phone is the identity.
     */
    protected function reachableCustomer(): User
    {
        $user = User::factory()->create(['email' => fake()->unique()->safeEmail()]);

        DeviceToken::query()->create([
            'user_id' => $user->getKey(),
            'token' => 'fcm-'.fake()->uuid(),
            'platform' => DevicePlatform::Android,
        ]);

        return $user;
    }

    protected function optOutOfPromotions(int $userId): void
    {
        NotificationPreference::query()->create([
            'user_id' => $userId,
            'promotional_push' => false,
            'promotional_email' => false,
        ]);
    }

    protected function configureAlertRecipients(string $emails): void
    {
        $this->setSetting(SendAdminAlertAction::RECIPIENTS_SETTING, $emails, SettingType::String);
    }

    protected function setSetting(string $key, string $value, SettingType $type): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => 'notifications', 'type' => $type],
        );

        app(SettingsRepository::class)->forget();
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
