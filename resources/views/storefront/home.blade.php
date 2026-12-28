{{--
 | The homepage is whatever the admin's home_sections rows say it is: order,
 | titles, contents and visibility all come from the database.
 |
 | The switch below is the fixed set of types from HomeSectionType - a known
 | list, not a free-form builder, so the layout cannot be broken from admin.
 | Each section arrives with its items already resolved and its raw config
 | intact, so this view neither queries nor decides anything. An unrecognised
 | type renders nothing rather than erroring.
 --}}
@use(\Florex\Content\Enums\HomeSectionType)
@use(\Florex\Content\Support\SiteSchema)

<x-layouts.storefront>
    <x-storefront.json-ld :data="SiteSchema::business()" />
    <x-storefront.json-ld :data="SiteSchema::website()" />

    @foreach ($sections as $section)
        @switch($section->type)
            @case(HomeSectionType::HeroSlider)
                <x-sections.hero-slider :section="$section" :banners="$section->items" />
                @break

            @case(HomeSectionType::CategoryGrid)
                <x-sections.category-grid :section="$section" :categories="$section->items" />
                @break

            @case(HomeSectionType::ProductCarousel)
                <x-sections.product-carousel :section="$section" :products="$section->items" />
                @break

            @case(HomeSectionType::CtaStrip)
                <x-sections.cta-strip :section="$section" />
                @break

            @case(HomeSectionType::Testimonials)
                <x-sections.testimonials :section="$section" :reviews="$section->items" />
                @break

            @case(HomeSectionType::FaqList)
                <x-sections.faq-list :section="$section" :faqs="$section->items" />
                @break

            @case(HomeSectionType::RichText)
                <x-sections.rich-text :section="$section" />
                @break
        @endswitch
    @endforeach
</x-layouts.storefront>
