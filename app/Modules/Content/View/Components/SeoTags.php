<?php

declare(strict_types=1);

namespace Florex\Content\View\Components;

use App\Support\Seo\PrivatePages;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-storefront.seo>` - the canonical address, the robots rule and the social
 * sharing tags of a page. A private or missing page gets `noindex` only.
 */
class SeoTags extends Component
{
    /** Listings whose further pages are pages of their own. */
    private const array PAGED_ROUTES = ['shop', 'category'];

    public bool $indexed;

    public function __construct(
        public string $title,
        public ?string $description = null,
        public ?string $image = null,
        public string $type = 'website',
        bool $noindex = false,
    ) {
        $this->indexed = ! $noindex && ! PrivatePages::isPrivate();
        $this->image = $image ?: setting('seo.share_image');
    }

    /**
     * The address without its query string: filters, sorting and tracking tags
     * show the same page. Page 2 and on keep their number, unless filtered.
     */
    public function canonical(): string
    {
        $query = request()->query();
        $page = $query['page'] ?? null;

        $isFurtherPage = request()->routeIs(...self::PAGED_ROUTES)
            && array_keys($query) === ['page']
            && is_string($page) && ctype_digit($page) && (int) $page > 1;

        return url()->current().($isFurtherPage ? '?page='.(int) $page : '');
    }

    /**
     * The picture shown when the page is shared; the logo when there is no other.
     */
    public function shareImage(): ?string
    {
        $path = $this->image ?: setting('brand.logo');

        return filled($path) ? asset($path) : null;
    }

    public function render(): View
    {
        return view('components.storefront.seo');
    }
}
