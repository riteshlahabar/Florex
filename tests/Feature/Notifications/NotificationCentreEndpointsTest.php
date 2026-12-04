<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Notifications\Enums\NotificationEvent;

/**
 * The seven notification-centre endpoints.
 *
 * The tests that matter are the IDOR ones: an id arrives in the URL, so an
 * unscoped lookup would let any signed-in customer read, mark or delete
 * somebody else's notifications. They must answer 404 - not 403, which would
 * confirm the row exists - and leave the row alone.
 */
class NotificationCentreEndpointsTest extends NotificationTestCase
{
    public function test_a_customer_sees_only_their_own_notifications(): void
    {
        [$user, $token] = $this->customerWithToken();
        [$other] = $this->customerWithToken();

        $mine = $this->notificationFor($user);
        $theirs = $this->notificationFor($other);

        $response = $this->asCustomer($token, 'GET', 'notifications')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $mine->id);

        $this->assertNotContains($theirs->id, array_column($response->json('data'), 'id'));
    }

    public function test_the_list_carries_the_deep_link_and_both_date_formats(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->notificationFor($user);

        $response = $this->asCustomer($token, 'GET', 'notifications')
            ->assertOk()
            ->assertJsonPath('data.0.action.type', 'order')
            ->assertJsonPath('data.0.action.order_number', 'FX10248')
            ->assertJsonPath('data.0.is_read', false);

        // dd-mm-yyyy HH:mm in IST to show, ISO to sort on, so the client never
        // parses or shifts a timezone.
        $this->assertMatchesRegularExpression(
            '/^\d{2}-\d{2}-\d{4} \d{2}:\d{2}$/',
            (string) $response->json('data.0.created_at'),
        );
        $this->assertNotNull($response->json('data.0.created_at_iso'));
    }

    public function test_the_unread_count_rides_along_with_the_list(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->notificationFor($user);
        $this->notificationFor($user);
        $this->notificationFor($user, readAt: now()->toDateTimeString());

        $this->asCustomer($token, 'GET', 'notifications')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.unread_count', 2);

        $this->asCustomer($token, 'GET', 'notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 2);
    }

    public function test_marking_one_read_clears_it_and_is_idempotent(): void
    {
        [$user, $token] = $this->customerWithToken();
        $notification = $this->notificationFor($user);

        $this->asCustomer($token, 'POST', "notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        // The app marks rows read optimistically and may retry after a dropped
        // connection, so a second call must not be an error.
        $this->asCustomer($token, 'POST', "notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->asCustomer($token, 'GET', 'notifications/unread-count')
            ->assertJsonPath('data.unread_count', 0);
    }

    public function test_read_all_reports_how_many_were_still_unread(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->notificationFor($user);
        $this->notificationFor($user);
        $this->notificationFor($user, readAt: now()->toDateTimeString());

        $this->asCustomer($token, 'POST', 'notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.marked_read', 2);

        $this->asCustomer($token, 'POST', 'notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.marked_read', 0);
    }

    public function test_read_all_does_not_touch_another_customers_notifications(): void
    {
        [, $token] = $this->customerWithToken();
        [$other] = $this->customerWithToken();

        $theirs = $this->notificationFor($other);

        $this->asCustomer($token, 'POST', 'notifications/read-all')->assertOk();

        $this->assertNull($theirs->fresh()?->read_at);
    }

    public function test_dismissing_a_notification_removes_it(): void
    {
        [$user, $token] = $this->customerWithToken();
        $notification = $this->notificationFor($user);

        $this->asCustomer($token, 'DELETE', "notifications/{$notification->id}")->assertOk();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    public function test_marking_somebody_elses_notification_read_is_a_404(): void
    {
        [, $token] = $this->customerWithToken();
        [$other] = $this->customerWithToken();

        $theirs = $this->notificationFor($other);

        $this->asCustomer($token, 'POST', "notifications/{$theirs->id}/read")
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->assertNull($theirs->fresh()?->read_at);
    }

    public function test_deleting_somebody_elses_notification_is_a_404_and_leaves_it_alone(): void
    {
        [, $token] = $this->customerWithToken();
        [$other] = $this->customerWithToken();

        $theirs = $this->notificationFor($other);

        $this->asCustomer($token, 'DELETE', "notifications/{$theirs->id}")
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');

        $this->assertDatabaseHas('notifications', ['id' => $theirs->id]);
    }

    public function test_a_notification_that_does_not_exist_is_a_404(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'notifications/'.fake()->uuid().'/read')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_the_literal_paths_are_never_read_as_a_notification_id(): void
    {
        [$user, $token] = $this->customerWithToken();
        $this->notificationFor($user, ['event' => NotificationEvent::OrderPlaced->value]);

        // `read-all` and `preferences` sit beside `{notification}`, which is
        // constrained to a uuid - so neither can be swallowed by the wildcard.
        $this->asCustomer($token, 'POST', 'notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.marked_read', 1);

        $this->asCustomer($token, 'GET', 'notifications/preferences')->assertOk();
    }

    public function test_every_endpoint_needs_a_token(): void
    {
        $paths = [
            ['GET', 'notifications'],
            ['GET', 'notifications/unread-count'],
            ['POST', 'notifications/read-all'],
            ['GET', 'notifications/preferences'],
            ['PATCH', 'notifications/preferences'],
        ];

        foreach ($paths as [$method, $path]) {
            $this->json($method, $this->url($path))
                ->assertUnauthorized()
                ->assertJsonPath('error.code', 'UNAUTHENTICATED');
        }
    }

    public function test_per_page_is_capped_server_side(): void
    {
        [$user, $token] = $this->customerWithToken();

        foreach (range(1, 3) as $ignored) {
            $this->notificationFor($user);
        }

        $this->asCustomer($token, 'GET', 'notifications?per_page=500')
            ->assertOk()
            ->assertJsonPath('meta.per_page', (int) config('api.pagination.max_per_page'));
    }
}
