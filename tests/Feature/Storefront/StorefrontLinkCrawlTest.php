<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Orders\Models\Order;

/**
 * Follows every link on the seeded storefront, signed in, and requests it.
 *
 * Matching hrefs against the route table is not enough: `/categories` once
 * matched the `/{slug}` catch-all and still 404'd. So each link is actually
 * requested, and must answer 200 or a deliberate redirect.
 */
class StorefrontLinkCrawlTest extends StorefrontTestCase
{
    private const MAX_PAGES = 200;

    public function test_every_link_on_the_seeded_storefront_resolves(): void
    {
        $this->seedStorefront();
        $customer = $this->signIn();
        $order = Order::factory()->delivered()->create(['user_id' => $customer->id]);

        $queue = ['/', '/account', '/account/orders/'.$order->order_number, '/search?q=rose', '/cart', '/checkout'];
        $seen = [];
        $broken = [];

        while ($queue !== [] && count($seen) < self::MAX_PAGES) {
            $path = array_shift($queue);
            if (isset($seen[$path])) {
                continue;
            }
            $seen[$path] = true;

            $response = $this->get($path);
            $status = $response->getStatusCode();

            if (! in_array($status, [200, 302], true)) {
                $broken[] = "{$path} -> {$status}";

                continue;
            }

            if ($status === 200 && str_contains((string) $response->headers->get('Content-Type'), 'html')) {
                foreach ($this->internalLinks((string) $response->getContent()) as $link) {
                    if (! isset($seen[$link])) {
                        $queue[] = $link;
                    }
                }
            }
        }

        $this->assertSame([], $broken, 'Dead links: '.implode(', ', $broken));
        $this->assertArrayHasKey('/categories', $seen, 'The Flower Categories page is linked from the menus');
        $this->assertGreaterThan(20, count($seen));
    }

    /**
     * Same-site GET links, without fragments. Assets, mailto/tel and the
     * external links are not pages of this site.
     *
     * @return list<string>
     */
    private function internalLinks(string $html): array
    {
        preg_match_all('/<a\b[^>]*\bhref="([^"]*)"/i', $html, $matches);
        $base = rtrim(url('/'), '/');
        $links = [];

        foreach ($matches[1] as $href) {
            $href = html_entity_decode($href);
            if (str_starts_with($href, $base)) {
                $href = substr($href, strlen($base)) ?: '/';
            }
            $href = explode('#', $href)[0];
            if ($href === '' || ! str_starts_with($href, '/') || str_starts_with($href, '//')
                || preg_match('/\.(css|js|webp|jpe?g|png|svg|ico|pdf)(\?|$)/i', $href) === 1
                || str_starts_with($href, '/admin')) {
                continue;
            }
            // Pagination and filter permutations add pages, not new link types.
            if (preg_match('/[?&](page|sort|colour_ids|available_only|delivery_date)=/', $href) === 1) {
                continue;
            }
            $links[] = $href;
        }

        return array_values(array_unique($links));
    }
}
