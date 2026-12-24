<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Http\Livewire\Admin\CustomersTable;
use Florex\Customers\Models\User;
use Florex\Notifications\Contracts\WhatsAppSender;
use Florex\Notifications\Database\Seeders\NotificationTemplateSeeder;
use Livewire\Livewire;
use Tests\Support\FakeWhatsApp;

/**
 * Staff approve, reject, question, suspend and reactivate a customer, and the
 * customer is told each time.
 */
class CustomerApprovalTest extends AdminTestCase
{
    private FakeWhatsApp $whatsApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(NotificationTemplateSeeder::class);
        $this->app->instance(WhatsAppSender::class, $this->whatsApp = new FakeWhatsApp);
        $this->setSettings(['notifications.admin_alert_emails' => 'ops@florex.example']);
    }

    private function decide(User $customer, string $status, ?string $note = null, AdminRole $role = AdminRole::Manager)
    {
        return $this->actingAs($this->admin($role), 'admin')
            ->from(route('admin.customers.show', $customer))
            ->post(route('admin.customers.approval', $customer), ['approval_status' => $status, 'approval_note' => $note]);
    }

    public function test_a_waiting_customer_is_approved_told_and_recorded(): void
    {
        $customer = User::factory()->approval(ApprovalStatus::Pending)->create(['name' => 'Asha']);

        $this->decide($customer, 'approved')->assertSessionHas('status', 'Asha: Approved.');

        $this->assertSame(ApprovalStatus::Approved, $customer->fresh()->approval_status);
        $this->assertDatabaseHas('customer_approvals', ['user_id' => $customer->id, 'from_status' => 'pending', 'to_status' => 'approved']);
        $this->assertDatabaseHas('notification_logs', ['event' => 'account.approved', 'channel' => 'whatsapp', 'status' => 'sent']);

        $this->get(route('admin.customers.show', $customer))->assertOk()->assertSee('Suspend')->assertDontSee('Reject');
    }

    public function test_asking_for_information_needs_the_question(): void
    {
        $customer = User::factory()->approval(ApprovalStatus::Pending)->create();

        $this->decide($customer, 'info_requested')
            ->assertSessionHasErrors(['approval_note' => 'Write what information you need from the customer.']);
        $this->decide($customer, 'info_requested', 'Please send your GSTIN.')->assertSessionHasNoErrors();

        $this->actingAs($customer->fresh())->get('/account')->assertSee('Please send your GSTIN.');
    }

    public function test_the_customers_answer_sends_the_account_back_for_approval(): void
    {
        $customer = User::factory()->approval(ApprovalStatus::InfoRequested, 'Your GSTIN?')->create();

        $this->actingAs($customer)->patch(route('account.profile.update'), [
            'name' => 'Asha', 'email' => 'asha@example.com', 'customer_type' => 'business',
            'business_name' => 'Asha Events', 'gstin' => '27abcde1234f1z5',
            'approval_status' => 'approved',
        ])->assertSessionHasNoErrors();

        $customer->refresh();
        $this->assertSame(ApprovalStatus::Pending, $customer->approval_status);
        $this->assertSame('27ABCDE1234F1Z5', $customer->gstin);
        $this->assertNull($customer->approval_note);
        $this->assertDatabaseHas('notification_logs', ['event' => 'admin.customer.pending']);
    }

    public function test_business_details_are_not_editable_at_any_other_time(): void
    {
        $customer = User::factory()->create(['business_name' => 'Old Name']);

        $this->actingAs($customer)->patch(route('account.profile.update'), [
            'name' => 'Asha', 'email' => 'asha@example.com', 'customer_type' => 'business', 'business_name' => 'New Name',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Old Name', $customer->fresh()->business_name);
    }

    public function test_suspending_signs_the_customer_out_and_reactivating_lets_them_buy(): void
    {
        $customer = User::factory()->create();
        $customer->createToken('app');

        $this->decide($customer, 'suspended', 'Unpaid dues.');
        $this->assertSame(0, $customer->tokens()->count());
        $this->assertSame('Unpaid dues.', $customer->fresh()->approval_note);

        $this->decide($customer, 'approved');
        $this->assertSame(ApprovalStatus::Approved, $customer->fresh()->approval_status);
        $this->assertDatabaseHas('notification_logs', ['event' => 'account.reactivated']);
    }

    public function test_a_step_that_does_not_follow_is_refused(): void
    {
        $customer = User::factory()->create();

        $this->decide($customer, 'rejected')->assertSessionHasErrors('approval_status');
        $this->assertSame(ApprovalStatus::Approved, $customer->fresh()->approval_status);
    }

    public function test_staff_without_the_ability_cannot_decide(): void
    {
        $customer = User::factory()->approval(ApprovalStatus::Pending)->create();
        $role = collect(AdminRole::cases())->first(fn (AdminRole $role): bool => ! $this->admin($role)->can('customers.manage'));

        $this->decide($customer, 'approved', role: $role)->assertForbidden();
        $this->assertSame(ApprovalStatus::Pending, $customer->fresh()->approval_status);
    }

    public function test_the_list_filters_by_approval(): void
    {
        User::factory()->create(['name' => 'Zz Approved']);
        User::factory()->approval(ApprovalStatus::Pending)->create(['name' => 'Zz Waiting']);
        $this->actingAs($this->admin(), 'admin');

        Livewire::test(CustomersTable::class)
            ->set('filters.approval', 'pending')
            ->assertSee('Zz Waiting')
            ->assertDontSee('Zz Approved');
    }

    public function test_a_new_sign_up_waits_and_florex_is_told(): void
    {
        $this->postJson('/api/v1/auth/otp/send', ['phone' => '9876543210'])->assertOk();
        preg_match('/\d{6}/', implode(' ', array_column($this->whatsApp->sent, 'message')) ?: implode(' ', $this->whatsApp->sent), $code);

        $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => '9876543210', 'code' => $code[0], 'mode' => 'signup',
            'name' => 'Asha', 'email' => 'asha@example.com', 'customer_type' => 'individual',
        ])->assertCreated()->assertJsonPath('data.user.approval_status', 'pending');

        $this->assertDatabaseHas('notification_logs', ['event' => 'account.registered', 'channel' => 'whatsapp']);
        $this->assertDatabaseHas('notification_logs', ['event' => 'admin.customer.pending']);
    }
}
