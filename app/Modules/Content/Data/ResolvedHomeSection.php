<?php

declare(strict_types=1);

namespace Florex\Content\Data;

use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Illuminate\Support\Collection;

/**
 * One home page section with its rows already resolved.
 *
 * The storefront and the Flutter home screen both render from this, so the two
 * clients cannot disagree about what the homepage contains - which is the whole
 * reason resolution happens here rather than once in a Blade view composer and
 * again in an API Resource.
 */
final readonly class ResolvedHomeSection
{
    /**
     * @param  array<string, mixed>  $config  the stored JSON, its payment wording kept
     *                                        current (PaymentWording) - layout keys
     *                                        like columns or button_label stay the
     *                                        consumer's business
     * @param  Collection<int, mixed>  $items  Products, Categories, Banners or
     *                                         Reviews, depending on the type;
     *                                         empty for the self-contained types
     */
    public function __construct(
        public int $id,
        public HomeSectionType $type,
        public ?string $title,
        public ?string $subtitle,
        public array $config,
        public Collection $items,
    ) {}

    /**
     * @param  Collection<int, mixed>  $items
     * @param  array<string, mixed>  $config
     */
    public static function fromSection(HomeSection $section, Collection $items, array $config): self
    {
        return new self(
            id: $section->id,
            type: $section->type,
            title: $section->title,
            subtitle: $section->subtitle,
            config: $config,
            items: $items,
        );
    }

    /**
     * A section that resolved to nothing renderable - an empty carousel or a
     * testimonials block on a fresh install with no approved reviews. The
     * self-contained types are never empty, because their content is the config.
     */
    public function isEmpty(): bool
    {
        return $this->type->resolvesItems() && $this->items->isEmpty();
    }
}
