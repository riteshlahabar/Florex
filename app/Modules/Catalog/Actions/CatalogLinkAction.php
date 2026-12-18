<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Admin\CategoryPickerRepository;
use Florex\Catalog\Repositories\Admin\ProductPickerRepository;

/**
 * The storefront page of a product or category an admin picked for a button
 * (a homepage banner), and back: which product or category a saved link
 * opens, so the form shows it picked. Other modules reach these through this
 * Action, never the repositories.
 */
class CatalogLinkAction
{
    public const string PRODUCT = 'product';

    public const string CATEGORY = 'category';

    public function __construct(
        private readonly ProductPickerRepository $products,
        private readonly CategoryPickerRepository $categories,
    ) {}

    /**
     * The picked item's page path and its name for the picker, by id or by
     * the slug in a saved link; null when there is no such item.
     *
     * @return array{type: string, id: int, link: string, label: string}|null
     */
    public function handle(string $type, ?int $id, ?string $slug = null): ?array
    {
        if ($id === null && ($slug === null || $slug === '')) {
            return null;
        }

        $item = match ($type) {
            self::PRODUCT => $this->products->forLink($id, $slug),
            self::CATEGORY => $this->categories->forLink($id, $slug),
            default => null,
        };

        return match (true) {
            $item instanceof Product => [
                'type' => self::PRODUCT, 'id' => $item->id, 'link' => '/product/'.$item->slug, 'label' => self::productLabel($item),
            ],
            $item instanceof Category => [
                'type' => self::CATEGORY, 'id' => $item->id, 'link' => '/category/'.$item->slug, 'label' => self::categoryLabel($item),
            ],
            default => null,
        };
    }

    /**
     * The saved link's product or category, when it is one's page.
     *
     * @return array{type: string, id: int, link: string, label: string}|null
     */
    public function fromLink(?string $link): ?array
    {
        if ($link !== null && preg_match('#^/(product|category)/([^/?\#]+)/?$#', $link, $match) === 1) {
            return $this->handle($match[1], null, rawurldecode($match[2]));
        }

        return null;
    }

    public static function productLabel(Product $product): string
    {
        return $product->name.' ('.$product->sku.')'.($product->is_active ? '' : ' - off');
    }

    public static function categoryLabel(Category $category): string
    {
        return $category->name.($category->is_active ? '' : ' - off');
    }
}
