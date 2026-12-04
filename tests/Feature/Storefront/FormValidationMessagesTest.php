<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;

/**
 * The project form standard says: validate per field, with field-specific
 * messages. So these tests assert the **exact wording** keyed to the **exact
 * field**, not merely that validation failed.
 *
 * That distinction is the whole value. `assertSessionHasErrors(['pincode'])`
 * passes against Laravel's default "The pincode field must be 6 digits.",
 * which is not the message this project ships - and a per-field message that
 * silently reverts to the framework default is exactly the regression a
 * rewritten FormRequest produces.
 *
 * One request per FormRequest under `Http/Requests/Web`, covering the
 * messages each one declares.
 */
class FormValidationMessagesTest extends StorefrontTestCase
{
    // --------------------------------------------------------------- addresses

    public function test_the_address_form_answers_per_field(): void
    {
        $this->signIn();

        $this->from(route('account.addresses'))
            ->post(route('account.addresses.store'), [
                'label' => '',
                'recipient_name' => '',
                'recipient_phone' => '12345',
                'pincode' => '42201',
                'area' => '',
                'full_address' => '',
            ])
            ->assertRedirect(route('account.addresses'))
            ->assertSessionHasErrors([
                'label' => 'Give this address a name, for example Home or Office.',
                'recipient_name' => 'Please enter who the flowers are for.',
                'recipient_phone' => 'Enter a valid 10-digit Indian mobile number.',
                'pincode' => 'A PIN code is exactly 6 digits.',
                'area' => 'Please enter the area or locality.',
                'full_address' => 'Please enter the full delivery address.',
            ]);
    }

    public function test_an_over_long_address_is_refused_with_its_own_message(): void
    {
        $this->signIn();

        $this->post(route('account.addresses.store'), [
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'pincode' => '422001',
            'area' => 'College Road',
            'full_address' => str_repeat('a', 501),
        ])->assertSessionHasErrors([
            'full_address' => 'Please keep the address under 500 characters.',
        ]);
    }

    /**
     * The failed submission has to come back to a page that shows the message
     * beside its own field and marks that field invalid - that is what the
     * "scroll to the first invalid field" script keys off. A redirect holding
     * the right errors is only half of the requirement.
     */
    public function test_a_failed_address_submission_renders_its_message_inline_and_marks_the_field(): void
    {
        $this->signIn();

        $this->from(route('account.addresses'))
            ->post(route('account.addresses.store'), ['pincode' => '42201'])
            ->assertRedirect(route('account.addresses'));

        $this->get(route('account.addresses'))
            ->assertOk()
            ->assertSee('A PIN code is exactly 6 digits.')
            // The hook the form-error script scrolls to.
            ->assertSee('data-invalid="true"', false)
            // The inline message is associated with its control, not just
            // printed near it.
            ->assertSee('id="pincode-error"', false)
            ->assertSee('aria-describedby="pincode-error"', false);
    }

    /**
     * The same association has to hold for a select and a textarea, not only
     * for a text input - the three control components build the attribute
     * separately, so one of them drifting is invisible without this.
     */
    public function test_a_failed_select_or_textarea_is_associated_with_its_message_too(): void
    {
        $this->setSettings([
            'contact.topics' => (string) json_encode(['Order support']),
        ]);

        $this->from(route('contact'))
            ->post(route('contact.store'), $this->enquiry(['topic' => '', 'message' => '']))
            ->assertRedirect(route('contact'));

        $this->get(route('contact'))
            ->assertOk()
            // topic is a <select>, message is a <textarea>.
            ->assertSee('id="topic-error"', false)
            ->assertSee('aria-describedby="topic-error"', false)
            ->assertSee('id="message-error"', false)
            ->assertSee('aria-describedby="message-error"', false);
    }

    /**
     * Required fields carry a red asterisk. It is rendered by x-form.label and
     * nowhere else, so this also proves the forms go through that component.
     */
    public function test_required_fields_are_marked_with_an_asterisk(): void
    {
        $this->signIn();

        $this->get(route('account.addresses'))
            ->assertOk()
            ->assertSee('<span class="required-mark" aria-hidden="true">*</span>', false)
            ->assertSee('<span class="sr-only">(required)</span>', false);
    }

    // ----------------------------------------------------------------- profile

    public function test_the_profile_form_answers_per_field(): void
    {
        $this->signIn();

        $this->patch(route('account.profile.update'), ['name' => '', 'email' => 'not-an-email'])
            ->assertSessionHasErrors([
                'name' => 'Please enter your name.',
                'email' => 'Enter a valid email address.',
            ]);
    }

    public function test_an_email_already_in_use_is_refused_but_the_customers_own_is_not(): void
    {
        User::factory()->create(['email' => 'taken@florex.example']);
        $customer = $this->signIn(['email' => 'mine@florex.example']);

        $this->patch(route('account.profile.update'), [
            'name' => 'Asha Kulkarni',
            'email' => 'taken@florex.example',
        ])->assertSessionHasErrors(['email' => 'That email address is already in use.']);

        // The unique rule ignores the customer's own row, so re-saving an
        // unchanged profile must not fail.
        $this->patch(route('account.profile.update'), [
            'name' => 'Asha Kulkarni',
            'email' => $customer->email,
        ])->assertSessionHasNoErrors();
    }

    public function test_an_over_long_name_is_refused_with_its_own_message(): void
    {
        $this->signIn();

        $this->patch(route('account.profile.update'), ['name' => str_repeat('a', 121)])
            ->assertSessionHasErrors(['name' => 'Your name cannot be longer than 120 characters.']);
    }

    // -------------------------------------------------------------------- cart

    public function test_adding_to_the_cart_answers_per_field(): void
    {
        $this->post(route('cart.store'), ['variant_id' => ''])
            ->assertSessionHasErrors([
                'variant_id' => 'Please choose an option before adding to the cart.',
            ]);

        $this->post(route('cart.store'), ['variant_id' => 999999])
            ->assertSessionHasErrors(['variant_id' => 'That option is no longer available.']);
    }

    public function test_an_unreasonable_cart_quantity_is_refused_with_its_own_message(): void
    {
        $variant = ProductVariant::factory()->create();

        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 0])
            ->assertSessionHasErrors(['quantity' => 'Choose at least one.']);

        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 100])
            ->assertSessionHasErrors([
                'quantity' => 'For larger quantities please contact FLOREX directly.',
            ]);
    }

    public function test_changing_a_line_quantity_answers_per_field(): void
    {
        $item = $this->myCartLine();

        $this->withSession(['florex.cart_token' => 'my-token'])
            ->patch(route('cart.update', $item->id), ['quantity' => ''])
            ->assertSessionHasErrors(['quantity' => 'Enter a quantity.']);

        $this->withSession(['florex.cart_token' => 'my-token'])
            ->patch(route('cart.update', $item->id), ['quantity' => 0])
            ->assertSessionHasErrors(['quantity' => 'Choose at least one, or remove the item.']);
    }

    // ---------------------------------------------------------------- wishlist

    public function test_saving_to_the_wishlist_answers_per_field(): void
    {
        $this->signIn();

        $this->post(route('account.wishlist.store'), ['product_id' => ''])
            ->assertSessionHasErrors(['product_id' => 'Choose a flower to save.']);

        $this->post(route('account.wishlist.store'), ['product_id' => 999999])
            ->assertSessionHasErrors(['product_id' => 'That flower is no longer available.']);
    }

    // -------------------------------------------------------------------- auth

    public function test_the_phone_step_answers_per_field(): void
    {
        $this->post(route('login.store'), ['phone' => ''])
            ->assertSessionHasErrors(['phone' => 'Please enter your mobile number.']);

        // Indian mobile numbers start 6-9 and are ten digits.
        $this->post(route('login.store'), ['phone' => '1234567890'])
            ->assertSessionHasErrors(['phone' => 'Enter a valid 10-digit Indian mobile number.']);
    }

    public function test_the_verify_step_answers_per_field(): void
    {
        $this->post(route('login.confirm'), ['firebase_token' => ''])
            ->assertSessionHasErrors([
                'firebase_token' => 'Enter the one-time password sent to your mobile number.',
            ]);

        $this->post(route('login.confirm'), [
            'firebase_token' => 'a-token',
            'name' => str_repeat('a', 121),
        ])->assertSessionHasErrors(['name' => 'Your name cannot be longer than 120 characters.']);
    }

    // ----------------------------------------------------------------- contact

    public function test_the_contact_form_answers_per_field(): void
    {
        $this->setSettings([
            'contact.topics' => (string) json_encode(['Order support', 'Product enquiry']),
        ]);

        // One request, six fields: the standard is per-field messages, so all
        // six must come back at once rather than one at a time.
        $this->post(route('contact.store'), [
            'name' => '',
            'contact' => '',
            'topic' => '',
            'message' => '',
        ])->assertSessionHasErrors([
            'name' => 'Please tell us your name.',
            'contact' => 'Please give us a mobile number or an email address so we can reply.',
            'topic' => 'Please choose what your enquiry is about.',
            'message' => 'Please tell us how we can help.',
        ]);
    }

    public function test_the_contact_reply_to_field_takes_a_mobile_number_or_an_email(): void
    {
        $this->setSettings([
            'contact.topics' => (string) json_encode(['Order support']),
        ]);

        $this->post(route('contact.store'), $this->enquiry(['contact' => 'neither-nor']))
            ->assertSessionHasErrors([
                'contact' => 'Enter a valid 10-digit mobile number or an email address.',
            ]);

        $this->post(route('contact.store'), $this->enquiry(['contact' => '9822001100']))
            ->assertSessionHasNoErrors();

        $this->post(route('contact.store'), $this->enquiry(['contact' => 'asha@florex.example']))
            ->assertSessionHasNoErrors();
    }

    public function test_a_topic_the_admin_never_offered_is_refused(): void
    {
        $this->setSettings([
            'contact.topics' => (string) json_encode(['Order support']),
        ]);

        // A hand-edited select must not be able to file an enquiry under a
        // category the client never created.
        $this->post(route('contact.store'), $this->enquiry(['topic' => 'Wholesale deal']))
            ->assertSessionHasErrors(['topic' => 'Please choose one of the listed topics.']);
    }

    public function test_a_too_short_contact_message_is_refused_with_its_own_message(): void
    {
        $this->setSettings([
            'contact.topics' => (string) json_encode(['Order support']),
        ]);

        $this->post(route('contact.store'), $this->enquiry(['message' => 'help']))
            ->assertSessionHasErrors([
                'message' => 'Please give us a little more detail - at least 10 characters.',
            ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function enquiry(array $overrides = []): array
    {
        return [
            'name' => 'Asha Kulkarni',
            'contact' => '9822001100',
            'topic' => 'Order support',
            'message' => 'Please tell me when my bouquet will arrive.',
            ...$overrides,
        ];
    }

    private function myCartLine(): CartItem
    {
        $cart = Cart::factory()->guest()->create(['session_token' => 'my-token']);

        return CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_variant_id' => ProductVariant::factory()->for(Product::factory())->create(),
            'quantity' => 2,
            'unit_price_paise' => 79500,
        ]);
    }
}
