<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use Florex\Content\Actions\SubmitContactFormAction;
use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Exceptions\InvalidContactTopicException;
use Florex\Content\Models\ContactSubmission;
use Florex\Content\Support\ContactTopics;
use Tests\Feature\DomainTestCase;

/**
 * The contact topic list is admin-editable content, not an enum, so it is
 * validated against the `contact.topics` setting.
 */
class SubmitContactFormTest extends DomainTestCase
{
    private SubmitContactFormAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'contact.topics' => '["Product enquiry","Order support","Delivery enquiry"]',
        ]);

        $this->action = app(SubmitContactFormAction::class);
    }

    public function test_a_submission_is_stored_as_new_for_the_admin_queue(): void
    {
        $submission = $this->action->handle(
            name: 'Priya Deshmukh',
            contact: '9876543210',
            topic: 'Order support',
            message: 'Can I change my delivery slot?',
        );

        $this->assertSame(ContactSubmissionStatus::New, $submission->status);
        $this->assertNull($submission->handled_by);
        $this->assertSame('Priya Deshmukh', $submission->name);
        $this->assertSame('9876543210', $submission->contact);
        $this->assertSame('Can I change my delivery slot?', $submission->message);
    }

    public function test_an_order_number_is_optional_and_recorded_when_given(): void
    {
        $withOrder = $this->action->handle(
            name: 'Priya',
            contact: 'priya@example.com',
            topic: 'Order support',
            message: 'Where is my order?',
            orderNumber: 'FX10248',
        );

        $withoutOrder = $this->action->handle(
            name: 'Rahul',
            contact: 'rahul@example.com',
            topic: 'Product enquiry',
            message: 'Do you deliver orchids?',
        );

        $this->assertSame('FX10248', $withOrder->order_number);
        $this->assertNull($withoutOrder->order_number);
    }

    public function test_surrounding_whitespace_is_trimmed(): void
    {
        $submission = $this->action->handle(
            name: '  Priya  ',
            contact: '  9876543210 ',
            topic: 'Product enquiry',
            message: '  Are roses available?  ',
        );

        $this->assertSame('Priya', $submission->name);
        $this->assertSame('9876543210', $submission->contact);
        $this->assertSame('Are roses available?', $submission->message);
    }

    public function test_a_topic_that_is_not_offered_is_refused(): void
    {
        $this->expectException(InvalidContactTopicException::class);

        $this->action->handle(
            name: 'Spam Bot',
            contact: 'bot@example.com',
            topic: 'Buy cheap watches',
            message: 'Click here.',
        );
    }

    public function test_a_refused_topic_writes_nothing(): void
    {
        try {
            $this->action->handle(
                name: 'Spam Bot',
                contact: 'bot@example.com',
                topic: 'Not on the list',
                message: 'Click here.',
            );
        } catch (InvalidContactTopicException) {
            // expected
        }

        $this->assertSame(0, ContactSubmission::query()->count());
    }

    public function test_the_offered_topics_come_from_the_setting(): void
    {
        $this->assertSame(
            ['Product enquiry', 'Order support', 'Delivery enquiry'],
            app(ContactTopics::class)->offered()
        );
    }

    public function test_editing_the_setting_changes_what_is_accepted(): void
    {
        $this->setSettings(['contact.topics' => '["Wholesale enquiry"]']);

        $submission = app(SubmitContactFormAction::class)->handle(
            name: 'Buyer',
            contact: 'buyer@example.com',
            topic: 'Wholesale enquiry',
            message: 'Bulk pricing?',
        );

        $this->assertSame('Wholesale enquiry', $submission->topic);
    }

    public function test_an_unconfigured_topic_list_accepts_anything_rather_than_breaking_the_page(): void
    {
        $this->setSettings(['contact.topics' => '']);

        $submission = app(SubmitContactFormAction::class)->handle(
            name: 'Priya',
            contact: '9876543210',
            topic: 'Anything',
            message: 'Hello.',
        );

        $this->assertSame('Anything', $submission->topic);
    }

    public function test_the_handled_fields_cannot_be_set_by_mass_assignment(): void
    {
        $submission = ContactSubmission::query()->create([
            'name' => 'Priya',
            'contact' => '9876543210',
            'topic' => 'Order support',
            'message' => 'Hello.',
            'handled_by' => 1,
        ]);

        $this->assertNull($submission->fresh()->handled_by);
    }
}
