<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use Florex\Content\Actions\SyncSectionBannersAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\Admin\BannerAdminRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/**
 * The banners of a banner slider section: `banners[]` the saved ones kept, in
 * the order shown (always one empty value first, so removing them all is a
 * real submission), and `banner_files[]` the new uploads, added after them.
 *
 * At least one and at most SyncSectionBannersAction::MAX in all. The Action
 * checks the limit again; this gives the message before any file is stored.
 *
 * @mixin HomeSectionRequest
 */
trait HomeSectionBannerRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function bannerRules(): array
    {
        if ($this->sectionType() !== HomeSectionType::HeroSlider) {
            return ['banners' => ['prohibited'], 'banner_files' => ['prohibited']];
        }

        return [
            'banners' => ['nullable', 'array'],
            'banners.*' => ['nullable', 'integer'],
            'banner_files' => ['nullable', 'array'],
            'banner_files.*' => ImageStore::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function bannerMessages(): array
    {
        return [
            'banners.prohibited' => 'Only a banner slider has banners.',
            'banner_files.prohibited' => 'Only a banner slider has banners.',
            'banner_files.array' => 'Choose the banner images again.',
            ...ImageStore::messages('banner_files.*', 'Each banner'),
            'config.seconds_per_slide.required' => 'Enter how many seconds each banner shows.',
            'config.seconds_per_slide.integer' => 'Seconds per slide must be a whole number.',
            'config.seconds_per_slide.min' => 'Seconds per slide must be at least 2.',
            'config.seconds_per_slide.max' => 'Seconds per slide can be at most 30.',
        ];
    }

    protected function checkBannerCount(Validator $validator): void
    {
        if ($this->sectionType() !== HomeSectionType::HeroSlider || $validator->errors()->has('banner_files*')) {
            return;
        }

        $section = $this->route('section');
        $saved = $section instanceof HomeSection ? app(BannerAdminRepository::class)->forSection($section)->count() : 0;
        $kept = $this->keptBannerIds();
        $total = ($kept === null ? $saved : count($kept)) + count($this->bannerUploads());

        if ($total > SyncSectionBannersAction::MAX) {
            $validator->errors()->add('banner_files', SyncSectionBannersAction::tooMany());
        } elseif ($total === 0) {
            $validator->errors()->add('banner_files', 'Upload at least one banner.');
        }
    }

    /**
     * A browser empties a file input when the form comes back with errors;
     * the page reads this to ask for the banners again.
     */
    protected function rememberChosenBanners(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty() && $this->bannerUploads() !== []) {
            $this->session()->flash('photos_again', ['banner_files']);
        }
    }

    /**
     * The saved banners kept, in the order posted - only this section's own;
     * null when the form did not post the list (nothing saved yet).
     *
     * @return array<int, int>|null
     */
    public function keptBannerIds(): ?array
    {
        $section = $this->route('section');

        if (! $section instanceof HomeSection || ! $this->has('banners')) {
            return null;
        }

        $own = app(BannerAdminRepository::class)->forSection($section)->pluck('id')->all();
        $posted = array_map('intval', array_filter((array) $this->input('banners', []), 'is_numeric'));

        return array_values(array_unique(array_intersect($posted, $own)));
    }

    /**
     * @return array<int, UploadedFile>
     */
    public function bannerUploads(): array
    {
        return array_values(array_filter((array) $this->file('banner_files', []), fn (mixed $file): bool => $file instanceof UploadedFile));
    }
}
