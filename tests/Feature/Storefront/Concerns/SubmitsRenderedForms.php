<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront\Concerns;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Testing\TestResponse;

/**
 * Submit the form a page actually rendered, rather than a payload the test
 * author believes it renders.
 *
 * Two defects on this project came from hand-written payloads, and neither
 * was visible from the assertion:
 *
 * - `POST /cart`, `PATCH /cart/{item}` and `POST /account/wishlist` had no
 *   form anywhere. Every test posted to the route directly, so the suite was
 *   green while a customer could not put a flower in their basket - the test
 *   *was* the missing form.
 * - The address edit screen rendered a checkbox that submits nothing when
 *   unchecked, which demoted the default address. A payload carrying
 *   `is_default => 1` passed whatever the form rendered, which was the thing
 *   under test.
 *
 * So the rule these helpers encode: **if a test's subject is a form, the
 * payload must come from the form.** An unchecked box contributes nothing,
 * exactly as a browser omits it; hidden inputs and pre-selected radios come
 * along, exactly as a browser sends them.
 */
trait SubmitsRenderedForms
{
    /**
     * Submit the form on `$page` whose action is `$action`, sending the fields
     * it actually renders. `$overrides` stands in for the customer typing
     * something different.
     *
     * `$verb` disambiguates when two forms share a URI, which they do on the
     * cart page: `cart.update` and `cart.destroy` are both `/cart/{item}` and
     * differ only by their spoofed method. Matching on the action alone picks
     * whichever comes first in the markup, so asking to remove a line
     * submitted the quantity form instead.
     *
     * @param  array<string, string>  $overrides
     */
    protected function submitForm(
        TestResponse $page,
        string $action,
        array $overrides = [],
        ?string $verb = null,
    ): TestResponse {
        $form = $this->findForm($page, $action, $verb);

        $this->assertNotNull(
            $form,
            "No form on this page posts to [{$action}]".($verb === null ? '' : " as {$verb}").'.'
        );

        $fields = $this->fieldsIn($form);
        $method = $this->spoofedVerb($form);

        return $this->call($method, $action, [...$fields, ...$overrides]);
    }

    /**
     * What a browser would post from `$form`: every named control, with
     * unchecked boxes and radios left out as a browser leaves them out, and
     * Laravel's `_token` / `_method` dropped - the test client supplies its
     * own token and the verb is passed separately.
     *
     * @return array<string, string>
     */
    protected function fieldsIn(DOMElement $form): array
    {
        $fields = [];

        foreach ($this->controlsIn($form) as $control) {
            $name = $control->getAttribute('name');
            $type = strtolower($control->getAttribute('type'));

            if ($name === '' || in_array($name, ['_token', '_method'], true)) {
                continue;
            }

            if (in_array($type, ['checkbox', 'radio'], true) && ! $control->hasAttribute('checked')) {
                continue;
            }

            $fields[$name] = $control->tagName === 'textarea'
                ? $control->textContent
                : $control->getAttribute('value');
        }

        return $fields;
    }

    /**
     * The fields the form posting to `$action` would send, without submitting
     * it - for a test that wants to assert on the payload itself.
     *
     * There is deliberately no "the single form on this page" variant. Every
     * storefront page carries the header's search form, so no page has exactly
     * one, and a helper that collected inputs across all of them would quietly
     * add `q` to every payload. The first version of this scraper did exactly
     * that: it ran `//form//input` over the whole document and the extra field
     * was harmless only because `q` is not validated anywhere.
     *
     * @return array<string, string>
     */
    protected function fieldsFor(TestResponse $page, string $action, ?string $verb = null): array
    {
        $form = $this->findForm($page, $action, $verb);

        $this->assertNotNull($form, "No form on this page posts to [{$action}].");

        return $this->fieldsIn($form);
    }

    /**
     * The form posting to `$action`, optionally the one whose spoofed method
     * is `$verb`. Several forms can share one action and differ only by their
     * hidden `_method`, so the verb is part of a form's identity here.
     */
    protected function findForm(TestResponse $page, string $action, ?string $verb = null): ?DOMElement
    {
        foreach ($this->formsIn($page) as $form) {
            if ($form->getAttribute('action') !== $action) {
                continue;
            }

            if ($verb !== null && $this->spoofedVerb($form) !== strtoupper($verb)) {
                continue;
            }

            return $form;
        }

        return null;
    }

    /**
     * @return array<int, DOMElement>
     */
    protected function formsIn(TestResponse $page): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($page->getContent());
        libxml_use_internal_errors($previous);

        $forms = [];

        foreach ((new DOMXPath($document))->query('//form') as $form) {
            /** @var DOMElement $form */
            $forms[] = $form;
        }

        return $forms;
    }

    /**
     * A form's real verb: its hidden `_method` where it has one, else POST.
     */
    protected function spoofedVerb(DOMElement $form): string
    {
        foreach ($form->getElementsByTagName('input') as $input) {
            /** @var DOMElement $input */
            if ($input->getAttribute('name') === '_method') {
                return strtoupper($input->getAttribute('value'));
            }
        }

        return 'POST';
    }

    /**
     * @return array<int, DOMElement>
     */
    protected function controlsIn(DOMElement $form): array
    {
        $controls = [];

        foreach (['input', 'textarea', 'select'] as $tag) {
            foreach ($form->getElementsByTagName($tag) as $control) {
                /** @var DOMElement $control */
                $controls[] = $control;
            }
        }

        return $controls;
    }
}
