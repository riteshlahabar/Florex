<?php

declare(strict_types=1);

namespace Florex\Content\Http\Resources;

use Florex\Catalog\Http\Resources\CategoryResource;
use Florex\Catalog\Http\Resources\ProductCardResource;
use Florex\Catalog\Http\Resources\ReviewResource;
use Florex\Content\Data\ResolvedHomeSection;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Support\HomeSectionFields;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One home page section, already resolved.
 *
 * The rows were resolved in Content, by the same Action the Blade storefront
 * uses, so the app home screen and the web homepage cannot disagree about what
 * the homepage contains. All this does is choose the right Resource per type.
 *
 * `config` is passed through: layout keys like columns or button_label are the
 * client's business, not the API's. Only its image paths change, to absolute
 * URLs like every other image in the API.
 *
 * @property-read ResolvedHomeSection $resource
 */
final class HomeSectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $section = $this->resource;

        return [
            'id' => $section->id,
            'type' => $section->type->value,
            'title' => $section->title,
            'subtitle' => $section->subtitle,
            'config' => $this->config(),
            'items' => $this->items($request),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function config(): array
    {
        $config = $this->resource->config;

        foreach (HomeSectionFields::for($this->resource->type) as $field => [, $kind]) {
            if ($kind === 'image' && filled($config[$field] ?? null)) {
                $config[$field] = asset($config[$field]);
            }
        }

        return $config;
    }

    /**
     * The self-contained types (CTA strip, rich text) carry their
     * content in `config` and resolve to no rows at all - an empty list, not a
     * null, so the client iterates without a type check.
     *
     * @return array<int, mixed>
     */
    private function items(Request $request): array
    {
        $items = $this->resource->items;

        return match ($this->resource->type) {
            HomeSectionType::HeroSlider => $this->slides(BannerResource::collection($items)->resolve($request)),
            HomeSectionType::CategoryGrid => CategoryResource::collection($items)->resolve($request),
            HomeSectionType::ProductCarousel => ProductCardResource::collection($items)->resolve($request),
            HomeSectionType::Testimonials => ReviewResource::collection($items)->resolve($request),
            HomeSectionType::FaqList => FaqResource::collection($items)->resolve($request),
            HomeSectionType::CtaStrip,
            HomeSectionType::RichText => [],
        };
    }

    /**
     * Banner slides in the admin's order. A slide uploaded on the section
     * form has no text of its own, so it carries the section's title and
     * subtitle - the app reads them from each slide.
     *
     * @param  array<int, array<string, mixed>>  $slides
     * @return array<int, array<string, mixed>>
     */
    private function slides(array $slides): array
    {
        return array_map(fn (array $slide): array => [
            ...$slide,
            'title' => $slide['title'] ?? $this->resource->title,
            'subtitle' => $slide['subtitle'] ?? $this->resource->subtitle,
        ], $slides);
    }
}
