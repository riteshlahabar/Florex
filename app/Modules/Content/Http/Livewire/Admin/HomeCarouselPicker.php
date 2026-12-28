<?php

declare(strict_types=1);

namespace Florex\Content\Http\Livewire\Admin;

use Florex\Admin\Enums\AdminAbility;
use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Http\Livewire\Admin\CatalogPicker;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Content\Models\HomeSection;

/**
 * The product carousel section's "which products" part: the shared
 * CatalogPicker posting `config[selection]`, `config[category_ids][]` and
 * `config[product_ids][]` for HomeSectionRequest - the keys
 * ResolveHomeSectionsAction reads.
 */
class HomeCarouselPicker extends CatalogPicker
{
    public function boot(): void
    {
        abort_unless((bool) auth('admin')->user()?->can(AdminAbility::ManageContent), 403);
    }

    public function mount(?HomeSection $section = null): void
    {
        $config = (array) ($section?->config ?? []);

        $this->start(
            is_string($config['selection'] ?? null) ? $config['selection'] : 'featured',
            CategorySelection::fromConfig($config),
            [...(array) ($config['product_ids'] ?? []), ...$this->legacySkus($config)],
        );
    }

    protected function fields(): array
    {
        return ['selection' => 'config[selection]', 'categories' => 'config[category_ids]', 'products' => 'config[product_ids]'];
    }

    protected function types(): array
    {
        return [
            'featured' => 'Featured flowers',
            'newest' => 'Newest flowers',
            'seasonal' => 'Seasonal flowers',
            'popular' => 'Popular flowers',
            'best_selling' => 'Best-selling flowers',
            'offer' => 'Flowers on offer',
            'manual' => 'Hand-picked products',
            'category' => 'Products from categories',
        ];
    }

    protected function manualType(): string
    {
        return 'manual';
    }

    protected function categoryType(): string
    {
        return 'category';
    }

    protected function help(): array
    {
        return [
            'categories_manual' => 'Optional: narrows the Products list below.',
            'categories' => 'The carousel shows products from these categories.',
            'products' => 'Shown in the carousel in the order chosen. Inactive products stay hidden until switched on.',
            'automatic' => 'The carousel shows the featured flowers on its own; nothing to choose.',
            'automatic_newest' => 'The carousel shows the most recently added flowers on its own; nothing to choose.',
            'automatic_seasonal' => 'The carousel shows the flowers labelled Seasonal; nothing to choose here.',
            'automatic_popular' => 'The carousel shows the flowers labelled Popular; nothing to choose here.',
            'automatic_best_selling' => 'The carousel shows the flowers labelled Best selling; nothing to choose here.',
            'automatic_offer' => 'The carousel shows the flowers on offer on its own; nothing to choose.',
        ];
    }

    /**
     * A config written with SKUs (an old form or a hand-made import) still
     * opens with those products chosen.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, int>
     */
    private function legacySkus(array $config): array
    {
        $skus = array_filter(array_map(
            fn (string $sku): string => strtoupper(trim($sku)),
            preg_split('/[\s,]+/', (string) (is_string($config['product_skus'] ?? null) ? $config['product_skus'] : '')) ?: [],
        ));

        $bySku = app(ProductAdminRepository::class)->idsBySku(array_values($skus));

        return array_values(array_filter(array_map(fn (string $sku): ?int => $bySku[$sku] ?? null, $skus)));
    }
}
