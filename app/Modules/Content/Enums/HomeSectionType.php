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
    case FaqList = 'faq_list';

    /**
     * Whether this type draws rows from another module, or is self-contained in
     * its own config. A CTA strip carries its own copy; a product carousel does
     * not, and an empty one should not be rendered.
     */
    /**
     * What the admin calls it.
     */
    public function label(): string
    {
        return match ($this) {
            self::HeroSlider => 'Banner slider',
            self::CategoryGrid => 'Category tiles',
            self::ProductCarousel => 'Product carousel',
            self::CtaStrip => 'Call-to-action strip',
            self::Testimonials => 'Customer reviews',
            self::UspBadges => 'Why-us badges',
            self::RichText => 'Text block',
            self::FaqList => 'FAQ block',
        };
    }

    public function resolvesItems(): bool
    {
        return match ($this) {
            self::HeroSlider, self::CategoryGrid, self::ProductCarousel, self::Testimonials, self::FaqList => true,
            self::CtaStrip, self::UspBadges, self::RichText => false,
        };
    }
}
