<?php

declare(strict_types=1);

namespace Florex\Content\Http\Controllers\Web;

use App\Support\Seo\SitemapXml;
use Florex\Content\Actions\BuildSitemapAction;
use Illuminate\Http\Response;

/**
 * The two files search engines ask for.
 */
class SearchEngineController
{
    public function sitemap(BuildSitemapAction $buildSitemap): Response
    {
        return response(SitemapXml::render($buildSitemap->handle()), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Private pages are not disallowed here on purpose: a search engine that may
     * not open a page never sees its `noindex`.
     */
    public function robots(): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: ".route('sitemap')."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
