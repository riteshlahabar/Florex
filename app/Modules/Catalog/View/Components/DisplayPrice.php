<?php

declare(strict_types=1);

namespace Florex\Catalog\View\Components;

use Florex\Catalog\Actions\GetDisplayPriceAction;
use Florex\Catalog\Data\DisplayPrice as DisplayPriceData;
use Florex\Catalog\Models\Product;
use Florex\Customers\Support\PriceAccess;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-product.display-price :product="$product" />` - a product's headline
 * price, resolved through `GetDisplayPriceAction` (injected here) so no view
 * calls the Action itself.
 *
 * `layout` picks the markup: `headline` (storefront card and product page),
 * `text` (a bare price string, as in search results) or `admin` (the products
 * table cell). All three quote the same number.
 */
class DisplayPrice extends Component
{
    private const VIEWS = [
        'headline' => 'components.product.display-price',
        'text' => 'components.product.display-price-text',
        'admin' => 'admin.catalog.rows.product-price',
    ];

    public ?DisplayPriceData $display;

    /** Staff always see prices; on the storefront only an approved customer does. */
    public bool $pricesVisible;

    public function __construct(
        GetDisplayPriceAction $displayPrice,
        PriceAccess $access,
        public Product $product,
        public string $layout = 'headline',
    ) {
        $this->display = $displayPrice->handle($product);
        $this->pricesVisible = $layout === 'admin' || $access->visible();
    }

    public function render(): View
    {
        return view(self::VIEWS[$this->layout] ?? self::VIEWS['headline']);
    }
}
