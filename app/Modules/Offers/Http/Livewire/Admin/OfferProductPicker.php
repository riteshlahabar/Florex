<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Livewire\Admin;

use Florex\Admin\Enums\AdminAbility;
use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Http\Livewire\Admin\CatalogPicker;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;

/**
 * The "Products shown" part of the Add / Edit offer form - the shared
 * CatalogPicker posting `selection_type`, `category_ids[]` and `product_ids[]`
 * for OfferRequest.
 */
class OfferProductPicker extends CatalogPicker
{
    public function boot(): void
    {
        abort_unless((bool) auth('admin')->user()?->can(AdminAbility::ManageOffers), 403);
    }

    public function mount(?Offer $offer = null): void
    {
        $config = $offer?->selection_config ?? [];

        $this->start(
            $offer?->selection_type?->value ?? OfferSelectionType::Manual->value,
            CategorySelection::fromConfig($config),
            (array) ($config['product_ids'] ?? []),
        );
    }

    protected function fields(): array
    {
        return ['selection' => 'selection_type', 'categories' => 'category_ids', 'products' => 'product_ids'];
    }

    protected function types(): array
    {
        return [
            'manual' => 'Hand-picked products',
            'category' => 'Products from categories',
            'newest' => 'Newest flowers',
            'featured' => 'Featured flowers',
        ];
    }

    protected function manualType(): string
    {
        return OfferSelectionType::Manual->value;
    }

    protected function categoryType(): string
    {
        return OfferSelectionType::Category->value;
    }

    protected function help(): array
    {
        return [
            'categories_manual' => 'Optional: narrows the Products list below.',
            'categories' => 'The offer shows every product in these categories.',
            'products' => 'Shown on the Offers page in the order chosen. Inactive products stay hidden until switched on.',
            'automatic' => 'The offer shows the most recently added flowers on its own; nothing to choose.',
            'automatic_featured' => 'The offer shows the featured flowers on its own; nothing to choose.',
        ];
    }
}
