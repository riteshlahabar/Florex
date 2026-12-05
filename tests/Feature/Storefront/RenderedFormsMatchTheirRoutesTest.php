<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Models\Product;
use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;
use Florex\Orders\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Feature\Storefront\Concerns\SubmitsRenderedForms;

/**
 * Every form the storefront renders must resolve to a real route *on the verb
 * it submits*.
 *
 * `EveryWriteRouteIsReachableTest` asks the question from the route's side -
 * does a form exist for this route. This asks it from the form's side, which
 * catches two things that one cannot:
 *
 * - a form whose action points at nothing, because the route was renamed;
 * - a form whose **verb** is wrong. Laravel spoofs PATCH and DELETE through a
 *   hidden `_method`, so a form that forgets `@method('PATCH')` posts to a
 *   PATCH-only route and gets a 405. The route exists, a form points at it,
 *   and the customer still cannot use it - a different symptom of the same
 *   failure as having no form at all.
 *
 * The cart page is why this is not theoretical here: `cart.update` and
 * `cart.destroy` are both `/cart/{item}` and the spoofed verb is the *only*
 * thing distinguishing them. Drop one `@method` and the wrong handler runs or
 * the request 405s, with nothing in the markup looking wrong.
 *
 * Pages are rendered rather than scanned as Blade source, because `@method`
 * and `route()` only become a verb and a URL once rendered - reading the
 * source would be checking the spelling of the intent rather than the result.
 */
class RenderedFormsMatchTheirRoutesTest extends StorefrontTestCase
{
    use SubmitsRenderedForms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedStorefront();
    }

    public function test_every_form_on_every_storefront_page_resolves_to_its_route(): void
    {
        $mismatches = [];
        $checked = 0;

        foreach ($this->pagesWithForms() as $label => $url) {
            foreach ($this->formsIn($this->get($url)->assertOk()) as $form) {
                $action = $form->getAttribute('action');

                if ($action === '') {
                    $mismatches[] = $label.': a form has no action';

                    continue;
                }

                $verb = strtoupper($form->getAttribute('method')) === 'GET'
                    ? 'GET'
                    : $this->spoofedVerb($form);

                $checked++;
                $failure = $this->resolutionFailure($action, $verb);

                if ($failure !== null) {
                    $mismatches[] = $label.': '.$verb.' '.$action.' - '.$failure;
                }
            }
        }

        $this->assertSame(
            [],
            $mismatches,
            "A rendered form does not resolve to a route on the verb it submits:\n  "
            .implode("\n  ", $mismatches)
        );

        // Discovery guard: zero forms checked would pass the assertion above.
        $this->assertGreaterThanOrEqual(
            16,
            $checked,
            "Only {$checked} forms were checked; the page list or the renderer has stopped working."
        );
    }

    /**
     * Why resolving `$action` as `$verb` fails, or null when it resolves.
     *
     * The 405 message names the verbs that *are* allowed rather than asserting
     * a cause, because the obvious reading is often wrong here. The `/{slug}`
     * CMS catch-all answers GET for almost any single segment, so a form
     * pointing at a path that is not a route at all - a renamed route, a
     * hand-typed action - comes back as "method not allowed" rather than "not
     * found". The first version of this said "a missing @method() spoof",
     * which would have sent the next person hunting for a spoof on a form
     * whose action was simply wrong.
     *
     * Allowed `GET, HEAD` against a POST form means the action is probably
     * wrong. Allowed `PATCH` or `DELETE` means the spoof is probably missing.
     */
    private function resolutionFailure(string $action, string $verb): ?string
    {
        $path = parse_url($action, PHP_URL_PATH) ?: '/';

        try {
            Route::getRoutes()->match(Request::create($path, $verb));

            return null;
        } catch (MethodNotAllowedHttpException $e) {
            $allowed = $e->getHeaders()['Allow'] ?? 'nothing';

            return "no route on this verb; this path allows [{$allowed}]"
                .' (GET/HEAD only against a write form usually means the action is wrong,'
                .' since the /{slug} CMS route answers GET for any single segment;'
                .' PATCH or DELETE usually means a missing @method() spoof)';
        } catch (NotFoundHttpException|UrlGenerationException $e) {
            return 'no route matches this path at all (404)';
        }
    }

    /**
     * Every storefront page that renders a form, signed in so the account
     * pages render too. Keyed by label for a readable failure.
     *
     * @return array<string, string>
     */
    private function pagesWithForms(): array
    {
        $customer = User::factory()->create(['name' => 'Asha Kulkarni']);
        $this->actingAs($customer);

        $product = Product::query()
            ->where('is_active', true)
            ->whereHas('variants', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();

        /** @var Address $address */
        $address = Address::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'pincode' => '422001',
            'area' => 'College Road',
            'full_address' => '12 Rose Villa, College Road, Nashik',
            'is_default' => false,
        ]);

        $order = Order::factory()->awaitingConfirmation()->create(['user_id' => $customer->id]);

        // A cart with a line, so the cart page renders its per-item forms -
        // the PATCH and DELETE pair this test exists for.
        $this->post(route('cart.store'), [
            'variant_id' => (string) $product->variants->firstWhere('is_active', true)->id,
            'quantity' => '1',
        ]);

        return [
            'home' => route('home'),
            'shop' => route('shop'),
            'product' => route('product', $product->slug),
            'cart' => route('cart'),
            'contact' => route('contact'),
            'account dashboard' => route('account.dashboard'),
            'account profile' => route('account.profile'),
            'address book' => route('account.addresses'),
            'address edit' => route('account.addresses.edit', $address->id),
            'wishlist' => route('account.wishlist'),
            'order detail' => route('account.orders.show', $order->order_number),
        ];
    }
}
