<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Catalog\Actions\ListSitemapItemsAction;
use Florex\Content\Repositories\PageRepository;
use Florex\Offers\Actions\ListLiveOffersAction;
use Illuminate\Database\Eloquent\Model;

/**
 * Every public address of the shop, once each. Private pages are left out by
 * never being listed (App\Support\Seo\PrivatePages names them).
 *
 * Not cached: an offer that ended or a product switched off must leave at once,
 * and only search engines ask for this.
 */
class BuildSitemapAction
{
    private const array FIXED_ROUTES = ['home', 'shop', 'categories', 'offers', 'faq', 'contact'];

    public function __construct(
        private readonly ListSitemapItemsAction $catalogue,
        private readonly ListLiveOffersAction $offers,
        private readonly PageRepository $pages,
    ) {}

    /**
     * @return array<string, string|null> address => last change
     */
    public function handle(): array
    {
        $catalogue = $this->catalogue->handle();
        $urls = [];

        foreach (self::FIXED_ROUTES as $route) {
            $urls[route($route)] = null;
        }

        // `+` keeps the first of two equal addresses: the contact page is both
        // a fixed route and a CMS page.
        return $urls
            + $this->urls('category', $catalogue['categories'])
            + $this->urls('product', $catalogue['products'])
            + $this->urls('offer', $this->offers->handle())
            + $this->urls('page', $this->pages->published());
    }

    /**
     * @param  iterable<int, Model>  $records
     * @return array<string, string|null>
     */
    private function urls(string $route, iterable $records): array
    {
        $urls = [];

        foreach ($records as $record) {
            $urls[route($route, $record->getAttribute('slug'))] = $record->updated_at?->toAtomString();
        }

        return $urls;
    }
}
