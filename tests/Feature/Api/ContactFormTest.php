<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Models\ContactSubmission;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;

/**
 * POST /content/contact
 *
 * Public, so it is the obvious endpoint to flood, and it writes a row an admin
 * has to read. The topic list is admin-editable content, so an off-list topic
 * is refused rather than quietly stored.
 */
class ContactFormTest extends ApiTestCase
{
    private const MESSAGE = 'I would like to change the delivery date on my order.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->setTopics(['Order enquiry', 'Delivery', 'Feedback']);
    }

    public function test_a_message_is_stored_for_an_admin_to_pick_up(): void
    {
        $this->postJson($this->url('content/contact'), [
            'name' => 'Asha Kulkarni',
            'contact' => '9822001100',
            'topic' => 'Delivery',
            'message' => self::MESSAGE,
            'order_number' => 'FX10248',
        ])->assertCreated();

        $this->assertDatabaseHas('contact_submissions', [
            'name' => 'Asha Kulkarni',
            'contact' => '9822001100',
            'topic' => 'Delivery',
            'order_number' => 'FX10248',
            'status' => ContactSubmissionStatus::New->value,
        ]);
    }

    public function test_the_order_number_is_optional(): void
    {
        $this->postJson($this->url('content/contact'), [
            'name' => 'Asha Kulkarni',
            'contact' => 'asha@example.com',
            'topic' => 'Feedback',
            'message' => self::MESSAGE,
        ])->assertCreated();

        $this->assertDatabaseHas('contact_submissions', ['order_number' => null]);
    }

    public function test_a_topic_that_is_not_offered_is_refused(): void
    {
        $this->postJson($this->url('content/contact'), [
            'name' => 'Someone',
            'contact' => '9800000000',
            // Not on the admin's list - the queue is not a free-text field.
            'topic' => 'Bulk SEO services',
            'message' => self::MESSAGE,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_CONTACT_TOPIC')
            ->assertJsonStructure(['error' => ['errors' => ['topic']]]);

        $this->assertSame(0, ContactSubmission::query()->count());
    }

    public function test_missing_fields_come_back_per_field(): void
    {
        $this->postJson($this->url('content/contact'), [])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.name.0', 'Please enter your name.')
            ->assertJsonPath('error.errors.contact.0', 'Please leave a phone number or email so we can reply.')
            ->assertJsonPath('error.errors.topic.0', 'Please choose what this is about.')
            ->assertJsonPath('error.errors.message.0', 'Please tell us how we can help.');
    }

    public function test_the_form_is_throttled(): void
    {
        $payload = [
            'name' => 'Asha Kulkarni',
            'contact' => '9822001100',
            'topic' => 'Delivery',
            'message' => self::MESSAGE,
        ];

        // Three per ten minutes per IP; the fourth must be refused.
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->postJson($this->url('content/contact'), $payload)->assertCreated();
        }

        $this->postJson($this->url('content/contact'), $payload)
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED')
            ->assertHeader('Retry-After');

        $this->assertSame(3, ContactSubmission::query()->count());
    }

    /**
     * @param  array<int, string>  $topics
     */
    private function setTopics(array $topics): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'contact.topics'],
            ['value' => json_encode($topics), 'group' => 'contact'],
        );

        app(SettingsRepository::class)->forget();
    }
}
