<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use Florex\Admin\Actions\RecordAdminLoginAction;
use Florex\Admin\Models\AdminUser;
use Florex\Cart\Actions\CountWishlistItemsAction;
use Florex\Cart\Models\Wishlist;
use Florex\Catalog\Models\Product;
use Florex\Customers\Actions\FindCustomerAddressAction;
use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;
use Florex\Orders\Actions\CountCustomerOrdersAction;
use Florex\Orders\Actions\CountNewOrdersAction;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Models\Order;
use Tests\Feature\DomainTestCase;

/**
 * The small Actions a module now offers so others stop reaching into its
 * repositories.
 */
class ModuleReadActionsTest extends DomainTestCase
{
    public function test_an_address_is_found_only_for_its_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $address = Address::query()->create([
            'user_id' => $owner->id,
            'label' => 'Home',
            'recipient_name' => 'Asha',
            'recipient_phone' => '9822001100',
            'full_address' => '12 Rose Villa',
            'area' => 'College Road',
            'pincode' => '422005',
        ]);

        $find = app(FindCustomerAddressAction::class);

        $this->assertTrue($find->handle($address->id, $owner->id)?->is($address));
        $this->assertNull($find->handle($address->id, $other->id));
    }

    public function test_customer_order_and_wishlist_counts_are_scoped(): void
    {
        $customer = User::factory()->create();
        Order::factory()->confirmed()->create(['user_id' => $customer->id]);
        Order::factory()->delivered()->create(['user_id' => $customer->id]);
        Order::factory()->confirmed()->create(['user_id' => User::factory()->create()->id]);
        Wishlist::query()->create(['user_id' => $customer->id, 'product_id' => Product::factory()->create()->id]);

        $this->assertSame(['total' => 2, 'in_progress' => 1], app(CountCustomerOrdersAction::class)->handle($customer->id));
        $this->assertSame(1, app(CountWishlistItemsAction::class)->handle($customer->id));
    }

    public function test_new_orders_counts_only_paid_orders_not_started(): void
    {
        Order::factory()->create(); // unpaid: waiting for its payment
        Order::factory()->create(['payment_method' => PaymentMethod::Cod]); // from before COD was removed
        Order::factory()->delivered()->create();
        Order::factory()->confirmed()->create();

        $this->assertSame(1, app(CountNewOrdersAction::class)->handle());
    }

    public function test_a_sign_in_is_stamped_on_the_admin(): void
    {
        $admin = AdminUser::factory()->create(['last_login_at' => null]);

        app(RecordAdminLoginAction::class)->handle($admin);

        $this->assertNotNull($admin->fresh()?->last_login_at);
    }
}
