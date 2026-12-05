<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Http\Livewire\Admin\ContactSubmissionsTable;
use Florex\Content\Models\ContactSubmission;
use Florex\Customers\Http\Livewire\Admin\CustomersTable;
use Florex\Customers\Models\User;
use Livewire\Livewire;

/**
 * Customers and their contact-form messages: read-only lists that export,
 * one write each (disable an account, move a message along).
 */
class CustomersAdminTest extends AdminTestCase
{
    private function message(array $overrides = []): ContactSubmission
    {
        return ContactSubmission::query()->create(array_merge([
            'name' => 'Asha', 'contact' => '9876543210', 'topic' => 'Order help',
            'order_number' => 'FX10001', 'message' => 'Can I change the slot?', 'status' => 'new',
        ], $overrides));
    }

    public function test_the_screens_render_for_a_manager(): void
    {
        $customer = User::factory()->create(['name' => 'Ravi Patil']);
        $message = $this->message();

        $this->actingAs($this->admin(), 'admin');

        $this->get(route('admin.customers.index'))->assertOk()->assertSee('Customers');
        $this->get(route('admin.customers.show', $customer))->assertOk()->assertSee('Ravi Patil')->assertSee('Disable this account');
        $this->get(route('admin.customers.messages.index'))->assertOk();
        $this->get(route('admin.customers.messages.show', $message))->assertOk()->assertSee('Can I change the slot?');
    }

    public function test_operations_and_content_editors_cannot_see_customers(): void
    {
        foreach ([AdminRole::Operations, AdminRole::ContentEditor] as $role) {
            $this->actingAs($this->admin($role), 'admin')
                ->get(route('admin.customers.index'))->assertForbidden();
        }
    }

    public function test_disabling_a_customer_revokes_their_tokens(): void
    {
        $customer = User::factory()->create();
        $customer->createToken('app');

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.customers.toggle', $customer))
            ->assertRedirect();

        $this->assertFalse($customer->refresh()->is_active);
        $this->assertSame(0, $customer->tokens()->count());

        $this->post(route('admin.customers.toggle', $customer));
        $this->assertTrue($customer->refresh()->is_active);
    }

    public function test_the_customer_list_searches_and_exports(): void
    {
        User::factory()->create(['name' => 'Ravi Patil', 'phone' => '+919800000001']);
        User::factory()->create(['name' => 'Meera Joshi', 'phone' => '+919800000002']);

        $this->actingAs($this->admin(), 'admin');

        Livewire::test(CustomersTable::class)
            ->set('search', 'Meera')
            ->assertSee('Meera Joshi')
            ->assertDontSee('Ravi Patil')
            ->call('export', 'csv')
            ->assertFileDownloaded();
    }

    public function test_moving_a_message_records_who_handled_it(): void
    {
        $admin = $this->admin();
        $message = $this->message();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.customers.messages.update', $message), ['status' => 'in_progress'])
            ->assertRedirect(route('admin.customers.messages.index'));

        $message->refresh();
        $this->assertSame(ContactSubmissionStatus::InProgress, $message->status);
        $this->assertSame($admin->id, $message->handled_by);
        $this->assertNotNull($message->handled_at);

        $this->patch(route('admin.customers.messages.update', $message), ['status' => 'new']);
        $this->assertNull($message->refresh()->handled_by);
    }

    public function test_an_unknown_state_is_refused(): void
    {
        $message = $this->message();

        $this->actingAs($this->admin(), 'admin')
            ->patch(route('admin.customers.messages.update', $message), ['status' => 'deleted'])
            ->assertSessionHasErrors('status');
    }

    public function test_the_message_list_filters_by_state(): void
    {
        $this->message(['name' => 'Open One']);
        $this->message(['name' => 'Done One', 'status' => 'closed']);

        $this->actingAs($this->admin(), 'admin');

        Livewire::test(ContactSubmissionsTable::class)
            ->set('filters.state', 'closed')
            ->assertSee('Done One')
            ->assertDontSee('Open One');
    }
}
