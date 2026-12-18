<?php

declare(strict_types=1);

namespace Florex\Content\Data;

use Illuminate\Http\UploadedFile;

/**
 * What a homepage section form edits besides the section row itself: a
 * banner slider's banners, or the FAQ list's questions. A null list means
 * "not posted - leave as is".
 */
final readonly class SectionChildren
{
    /**
     * @param  array<int, int>|null  $keepBannerIds
     * @param  array<int, UploadedFile>  $bannerUploads
     * @param  array<int, array{id: int|null, category: string, question: string, answer: string, is_active: bool}>|null  $faqs
     */
    public function __construct(
        public ?array $keepBannerIds = null,
        public array $bannerUploads = [],
        public ?array $faqs = null,
    ) {}
}
