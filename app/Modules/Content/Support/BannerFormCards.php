<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use Florex\Catalog\Actions\CatalogLinkAction;
use Florex\Content\Models\Banner;
use Illuminate\Support\Collection;

/**
 * The cards of the banner slider form (admin/content/home/banners-field):
 * one per saved banner, prefilled with its text and the product or category
 * its button opens; after a refused save, in the order the admin left them
 * with what they typed, plus one card per new upload to choose again.
 */
final class BannerFormCards
{
    public function __construct(private readonly CatalogLinkAction $links) {}

    /**
     * @param  Collection<int, Banner>  $banners
     * @return array{saved: array<int, array<string, mixed>>, pending: array<int, array<string, mixed>>}
     */
    public function forForm(Collection $banners): array
    {
        $typed = session()->hasOldInput() ? old() : null;

        if (is_array($typed) && is_array($typed['banners'] ?? null)) {
            $order = array_values(array_map('intval', array_filter($typed['banners'], 'is_numeric')));
            $banners = $banners->sortBy(fn (Banner $banner) => in_array($banner->id, $order, true) ? array_search($banner->id, $order, true) : PHP_INT_MAX)->values();
        }

        $saved = $banners->map(fn (Banner $banner): array => [
            'banner' => $banner,
            'kept' => ! isset($order) || in_array($banner->id, $order, true),
            'key' => "banner_text.{$banner->id}",
            'values' => is_array($typed) && is_array($typed['banner_text'][$banner->id] ?? null)
                ? $this->typed($typed['banner_text'][$banner->id])
                : $this->savedValues($banner),
        ])->all();

        $pending = [];
        foreach (is_array($typed) ? (array) ($typed['new_banner_text'] ?? []) : [] as $entry) {
            $pending[] = ['banner' => null, 'kept' => true, 'key' => 'new_banner_text.'.count($pending), 'values' => $this->typed((array) $entry)];
        }

        return ['saved' => $saved, 'pending' => $pending];
    }

    /**
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        return ['title' => '', 'subtitle' => '', 'cta_text' => '', 'link_to' => CatalogLinkAction::PRODUCT,
            'product_id' => '', 'product_label' => '', 'category_id' => '', 'category_label' => '', 'cta_link' => '', 'remove_mobile_image' => ''];
    }

    /**
     * @return array<string, mixed>
     */
    private function savedValues(Banner $banner): array
    {
        $target = $this->links->fromLink($banner->cta_link);
        $values = ['title' => $banner->title, 'subtitle' => $banner->subtitle, 'cta_text' => $banner->cta_text] + self::blank();

        if ($target !== null) {
            return ['link_to' => $target['type'], "{$target['type']}_id" => $target['id'], "{$target['type']}_label" => $target['label']] + $values;
        }

        return filled($banner->cta_link) ? ['link_to' => 'other', 'cta_link' => $banner->cta_link] + $values : $values;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function typed(array $entry): array
    {
        $values = array_intersect_key($entry, self::blank()) + self::blank();

        foreach ([CatalogLinkAction::PRODUCT, CatalogLinkAction::CATEGORY] as $type) {
            $id = $values["{$type}_id"];
            if (is_numeric($id)) {
                $values["{$type}_label"] = $this->links->handle($type, (int) $id)['label'] ?? '';
            }
        }

        return $values;
    }
}
