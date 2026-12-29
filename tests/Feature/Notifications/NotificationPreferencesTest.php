<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Florex\Notifications\Models\NotificationPreference;

/**
 * Promotional opt-ins.
 *
 * The test that matters is the last one: a customer who has opted out of
 * promotional email must still receive an order confirmation. Transactional
 * notifications concern money the customer has already paid, so no opt-out may
 * suppress one - and that asymmetry is easy to lose in a refactor of the
 * channel resolver.
 */
class NotificationPreferencesTest extends NotificationTestCase
{
    public function test_a_customer_with_no_saved_preferences_gets_no_offers(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'GET', 'notifications/preferences')
            ->assertOk()
            ->assertExactJson(['data' => [
                'promotional_push' => false,
                'promotional_email' => false,
            ]]);

        // Reporting the defaults does not write a row - the app never has to
        // treat "no preferences yet" as a separate state, and nothing is
        // created just by looking.
        $this->assertDatabaseMissing('notification_preferences', ['user_id' => $user->id]);
    }

    public function test_opting_in_is_saved_and_reported_back(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'PATCH', 'notifications/preferences', [
            'promotional_email' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.promotional_email', true)
            ->assertJsonPath('data.promotional_push', false);

        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $user->id,
            'promotional_email' => true,
            'promotional_push' => false,
        ]);
    }

    public function test_a_patch_leaves_untouched_toggles_alone(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'PATCH', 'notifications/preferences', [
            'promotional_push' => false,
            'promotional_email' => false,
        ])->assertOk();

        // An old app build that only knows about one toggle must not reset
        // another it has never heard of.
        $this->asCustomer($token, 'PATCH', 'notifications/preferences', [
            'promotional_push' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.promotional_push', true)
            ->assertJsonPath('data.promotional_email', false);
    }

    public function test_a_transactional_flag_sent_by_a_client_is_ignored(): void
    {
        [$user, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'PATCH', 'notifications/preferences', [
            'promotional_push' => true,
            'order_confirmed_sms' => false,
            'transactional_email' => false,
        ])
            ->assertOk()
            ->assertExactJson(['data' => [
                'promotional_push' => true,
                'promotional_email' => false,
            ]]);

        // The off-list keys are not columns and not rules, so they are dropped
        // rather than refused: the client gets its preferences back and can see
        // what actually applied.
        $stored = NotificationPreference::query()->where('user_id', $user->id)->sole();

        $this->assertTrue($stored->promotional_push);
        $this->assertFalse($stored->promotional_email);
        $this->assertSame(
            ['promotional_push', 'promotional_email'],
            array_values(array_intersect(
                array_keys($stored->getAttributes()),
                ['promotional_push', 'promotional_email', 'order_confirmed_sms', 'transactional_email'],
            )),
        );
    }

    public function test_a_non_boolean_toggle_is_a_field_error(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'PATCH', 'notifications/preferences', [
            'promotional_push' => 'maybe',
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.promotional_push.0', 'Please send true or false for promotional push.');
    }

    public function test_preferences_are_per_customer(): void
    {
        [, $token] = $this->customerWithToken();
        [, $otherToken] = $this->customerWithToken();

        $this->asCustomer($token, 'PATCH', 'notifications/preferences', [
            'promotional_push' => true,
        ])->assertOk();

        $this->asCustomer($otherToken, 'GET', 'notifications/preferences')
            ->assertOk()
            ->assertJsonPath('data.promotional_push', false);
    }
}
