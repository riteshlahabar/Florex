<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Catalog\Data\CategorySelection;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ProductRepository;
use Florex\Catalog\Repositories\ReviewRepository;
use Florex\Content\Data\ResolvedHomeSection;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\BannerRepository;
use Florex\Content\Repositories\FaqRepository;
use Florex\Payments\Support\PaymentWording;
use Illuminate\Support\Collection;

/**
 * The homepage, with every section's rows resolved - the one place a home
 * section's config becomes real products, categories, banners or reviews.
 *
 * It exists so the storefront and the Flutter home screen render identical
 * sections from identical rows. Resolving in a Blade view composer and again in
 * an API Resource is exactly the "web and app disagree" failure the Action layer
 * is here to prevent, and a sixth carousel mode would then be three changes
 * instead of one.
 *
 * Wraps GetHomeSectionsAction rather than replacing it: a caller that only needs
 * the section rows should still use that.
 */
class ResolveHomeSectionsAction
{
    public function __construct(
        private readonly GetHomeSectionsAction $sections,
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly ReviewRepository $reviews,
        private readonly BannerRepository $banners,
        private readonly FaqRepository $faqs,
        private readonly PaymentWording $paymentWording,
    ) {}

    /**
     * @return Collection<int, ResolvedHomeSection>
     */
    public function handle(bool $skipEmpty = true): Collection
    {
        $resolved = $this->sections->handle()->map(
            fn (HomeSection $section): ResolvedHomeSection => ResolvedHomeSection::fromSection(
                $section,
                $this->itemsFor($section),
                $this->paymentWording->resolveBadges($section->config ?? []),
            )
        );

        if ($skipEmpty) {
            $resolved = $resolved->reject(
                fn (ResolvedHomeSection $section): bool => $section->isEmpty()
            );
        }

        return $resolved->values();
    }

    /**
     * @return Collection<int, mixed>
     */
    private function itemsFor(HomeSection $section): Collection
    {
        $config = $section->config ?? [];

        return match ($section->type) {
            HomeSectionType::HeroSlider => $this->heroBanners($config),
            HomeSectionType::CategoryGrid => $this->gridCategories($config),
            HomeSectionType::ProductCarousel => $this->carouselProducts($config),
            HomeSectionType::Testimonials => $this->testimonials($config),
            HomeSectionType::FaqList => $this->faqs->groupedActive()->flatten(1)->take($this->limit($config, 5))->values(),
            default => new Collection,
        };
    }

    /**
     * Named banner ids in the admin's order, or every live banner when the list
     * is empty. Scheduling is still decided by BannerRepository against the
     * clock, so a listed-but-expired banner stays out.
     *
     * @param  array<string, mixed>  $config
     * @return Collection<int, mixed>
     */
    private function heroBanners(array $config): Collection
    {
        $live = $this->banners->activeForSlider();
        $ids = $this->intList($config['banner_ids'] ?? []);

        if ($ids === []) {
            return $live->values();
        }

        $keyed = $live->keyBy('id');

        return (new Collection($ids))
            ->map(fn (int $id) => $keyed->get($id))
            ->filter()
            ->values();
    }

    /**
     * @param  array<string, mixed>  $config
     * @return Collection<int, mixed>
     */
    private function gridCategories(array $config): Collection
    {
        $tree = $this->categories->menuTree();
        $ids = CategorySelection::fromConfig($config);

        if ($ids === []) {
            return $tree->values();
        }

        $keyed = $tree->keyBy('id');

        return (new Collection($ids))
            ->map(fn (int $id) => $keyed->get($id))
            ->filter()
            ->values();
    }

    /**
     * The carousel's selection modes. A mode this does not know falls back to
     * featured rather than rendering an empty block, because a typo in an admin
     * config should not blank out the homepage.
     *
     * @param  array<string, mixed>  $config
     * @return Collection<int, mixed>
     */
    private function carouselProducts(array $config): Collection
    {
        $limit = $this->limit($config, 8);
        $selection = is_string($config['selection'] ?? null) ? $config['selection'] : 'featured';

        return match ($selection) {
            'manual' => $this->products->byIds($this->intList($config['product_ids'] ?? []), $limit),
            'category' => $this->categoryProducts($config, $limit),
            'newest' => $this->products->newest($limit),
            'offer' => $this->products->offerProducts($limit),
            default => $this->products->featured($limit),
        };
    }

    /**
     * @param  array<string, mixed>  $config
     * @return Collection<int, mixed>
     */
    private function categoryProducts(array $config, int $limit): Collection
    {
        return $this->products->byCategories(CategorySelection::fromConfig($config), $limit);
    }

    /**
     * Hand-picked reviews in the admin's order when `review_ids` is set,
     * otherwise the top-rated ones.
     *
     * Approved reviews only either way - naming an id cannot publish a pending
     * review. A fresh install has none, so this section is expected to resolve
     * empty and be skipped rather than render blank.
     *
     * @param  array<string, mixed>  $config
     * @return Collection<int, mixed>
     */
    private function testimonials(array $config): Collection
    {
        $limit = $this->limit($config, 3);
        $ids = $this->intList($config['review_ids'] ?? []);

        if ($ids !== []) {
            return $this->reviews->byIds($ids, $limit);
        }

        return $this->reviews->topRated($limit);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function limit(array $config, int $default): int
    {
        $limit = is_numeric($config['limit'] ?? null) ? (int) $config['limit'] : $default;

        return max(1, min($limit, 24));
    }

    /**
     * @return array<int, int>
     */
    private function intList(mixed $value): array
    {
        return array_values(array_filter(array_map('intval', (array) $value)));
    }
}
