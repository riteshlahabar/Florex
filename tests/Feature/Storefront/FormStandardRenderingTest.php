<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

/**
 * The project form standard as the customer actually meets it.
 *
 * Separate from `FormValidationMessagesTest` because the subject is different:
 * that suite proves each Form Request produces the right words, this one
 * proves the shared components in `resources/views/components/form/` put them
 * on the page in a usable way. A Form Request can be perfect and the message
 * still never reach anyone.
 *
 * Three things the standard requires, none of which a redirect-with-errors
 * assertion can see:
 *
 * - a red asterisk on every required field;
 * - the message inline beside its own field, with the field marked so the
 *   scroll-to-first-invalid script can find it;
 * - the message programmatically associated with its control, so a screen
 *   reader reads it rather than only announcing "invalid".
 *
 * The last of those shipped broken. `x-form.input` emitted
 * `aria-describedby="{name}-error"` while `x-form.field` rendered the message
 * with no id at all, so the attribute pointed at nothing; `x-form.select` and
 * `x-form.textarea` omitted the attribute entirely. The three control
 * components build it separately, which is why all three are exercised here.
 */
class FormStandardRenderingTest extends StorefrontTestCase
{
    /**
     * Required fields carry a red asterisk. It is rendered by `x-form.label`
     * and nowhere else, so this also proves the forms go through that
     * component rather than hand-rolling their own labels.
     */
    public function test_required_fields_are_marked_with_an_asterisk(): void
    {
        $this->signIn();

        $this->get(route('account.addresses'))
            ->assertOk()
            ->assertSee('<span class="required-mark" aria-hidden="true">*</span>', false)
            // The asterisk is decorative, so the requirement is also stated
            // for a screen reader rather than left as a visual convention.
            ->assertSee('<span class="sr-only">(required)</span>', false);
    }

    /**
     * A failed submission has to come back to a page that shows the message
     * beside its own field and marks that field invalid. A redirect holding
     * the right errors is only half of the requirement.
     */
    public function test_a_failed_text_field_renders_its_message_inline_and_marks_itself(): void
    {
        $this->signIn();

        $this->from(route('account.addresses'))
            ->post(route('account.addresses.store'), ['pincode' => '42201'])
            ->assertRedirect(route('account.addresses'));

        $this->get(route('account.addresses'))
            ->assertOk()
            ->assertSee('A PIN code is exactly 6 digits.')
            // The hook resources/js/storefront/form-errors.js scrolls to.
            ->assertSee('data-invalid="true"', false)
            ->assertSee('id="pincode-error"', false)
            ->assertSee('aria-describedby="pincode-error"', false);
    }

    /**
     * The same association has to hold for a select and a textarea. The
     * contact form has one of each - `topic` is a `<select>`, `message` is a
     * `<textarea>`.
     */
    public function test_a_failed_select_or_textarea_is_associated_with_its_message_too(): void
    {
        $this->setSettings([
            'contact.topics' => (string) json_encode(['Order support']),
        ]);

        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => 'Asha Kulkarni',
                'contact' => '9822001100',
                'topic' => '',
                'message' => '',
            ])
            ->assertRedirect(route('contact'));

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('id="topic-error"', false)
            ->assertSee('aria-describedby="topic-error"', false)
            ->assertSee('id="message-error"', false)
            ->assertSee('aria-describedby="message-error"', false);
    }

    /**
     * The summary block at the top of a form links each entry to its own
     * field, so the summary and the inline messages agree and a keyboard user
     * can jump straight to what failed.
     */
    public function test_the_error_summary_links_each_entry_to_its_field(): void
    {
        $this->signIn();

        $this->from(route('account.addresses'))
            ->post(route('account.addresses.store'), ['label' => '', 'pincode' => '42201'])
            ->assertRedirect(route('account.addresses'));

        $this->get(route('account.addresses'))
            ->assertOk()
            ->assertSee('class="form-error-summary"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('href="#label"', false)
            ->assertSee('href="#pincode"', false);
    }

    /**
     * A valid field must not be marked invalid. Without this, a component
     * that hardcoded `data-invalid="true"` would pass every assertion above
     * and send the scroll script to the wrong field.
     */
    public function test_a_valid_field_is_not_marked_invalid(): void
    {
        $this->signIn();

        $this->get(route('account.addresses'))
            ->assertOk()
            ->assertSee('data-invalid="false"', false)
            ->assertDontSee('data-invalid="true"', false)
            ->assertDontSee('class="form-error-summary"', false);
    }
}
