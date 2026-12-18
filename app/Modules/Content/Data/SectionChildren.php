<?php

declare(strict_types=1);

namespace Florex\Content\Data;

use Illuminate\Http\UploadedFile;

/**
 * What a homepage section form edits besides the section row itself: a
 * banner slider's banners and each one's text and phone image, or the FAQ list's questions.
 * A null list means "not posted - leave as is".
 *
 * @phpstan-type BannerText array{title: string|null, subtitle: string|null, cta_text: string|null, cta_link: string|null}
 */
final readonly class SectionChildren
{
    /**
     * @param  array<int, int>|null  $keepBannerIds
     * @param  array<int, UploadedFile>  $bannerUploads
     * @param  array<int, array{id: int|null, category: string, question: string, answer: string, is_active: bool}>|null  $faqs
     * @param  array<int, BannerText>  $bannerTexts  by saved banner id
     * @param  array<int, BannerText>  $newBannerTexts  in the order of $bannerUploads
     * @param  BannerMobileImages  $bannerMobiles  each banner's phone image, chosen or removed
     */
    public function __construct(
        public ?array $keepBannerIds = null,
        public array $bannerUploads = [],
        public ?array $faqs = null,
        public array $bannerTexts = [],
        public array $newBannerTexts = [],
        public BannerMobileImages $bannerMobiles = new BannerMobileImages,
    ) {}
}
