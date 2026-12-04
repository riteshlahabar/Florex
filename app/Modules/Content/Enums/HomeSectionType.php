<?php

declare(strict_types=1);

namespace Florex\Content\Enums;

/**
 * A fixed set of section types, not a free-form page builder: the admin can
 * reorder, retitle and toggle sections but cannot break the layout. See D7.
 */
enum HomeSectionType: string
{
    case HeroSlider = 'hero_slider';
    case CategoryGrid = 'category_grid';
    case ProductCarousel = 'product_carousel';
    case CtaStrip = 'cta_strip';
    case Testimonials = 'testimonials';
    case UspBadges = 'usp_badges';
    case RichText = 'rich_text';

    /**
     * Whether this type draws rows from another module, or is self-contained in
     * its own config. A CTA strip carries its own copy; a product carousel does
     * not, and an empty one should not be rendered.
     */
    public function resolvesItems(): bool
    {
        return match ($this) {
            self::HeroSlider, self::CategoryGrid, self::ProductCarousel, self::Testimonials => true,
            self::CtaStrip, self::UspBadges, self::RichText => false,
        };
    }
}
