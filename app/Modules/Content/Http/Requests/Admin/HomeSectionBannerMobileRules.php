<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use Florex\Content\Data\BannerMobileImages;
use Florex\Content\Enums\HomeSectionType;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

/**
 * Each banner's optional phone image on the banner slider form, posted
 * inside its card: `banner_text[id][mobile_image]` (a file) and
 * `banner_text[id][remove_mobile_image]` for a saved banner,
 * `new_banner_text[n][mobile_image]` with the n-th file of `banner_files[]`.
 * Checked like the desktop image (ImageStore::rules).
 *
 * @mixin HomeSectionRequest
 */
trait HomeSectionBannerMobileRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function bannerMobileRules(): array
    {
        if ($this->sectionType() !== HomeSectionType::HeroSlider) {
            return [];
        }

        $rules = ['new_banner_text.*.mobile_image' => ImageStore::rules()];
        foreach ($this->keptBannerIds() ?? [] as $id) {
            $rules["banner_text.{$id}.mobile_image"] = ImageStore::rules();
            $rules["banner_text.{$id}.remove_mobile_image"] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function bannerMobileMessages(): array
    {
        return [
            ...ImageStore::messages('banner_text.*.mobile_image', 'The mobile image'),
            ...ImageStore::messages('new_banner_text.*.mobile_image', 'The mobile image'),
            'banner_text.*.remove_mobile_image.boolean' => 'Tick or untick "Remove mobile image".',
        ];
    }

    /**
     * A mobile image needs its banner: a new card without a chosen banner
     * image would lose it silently.
     */
    protected function checkBannerMobiles(Validator $validator): void
    {
        if ($this->sectionType() !== HomeSectionType::HeroSlider) {
            return;
        }

        $files = count($this->bannerUploads());
        foreach ($this->newMobileFiles() as $position => [$key]) {
            if ($position >= $files && ! $validator->errors()->has("new_banner_text.{$key}.mobile_image")) {
                $validator->errors()->add("new_banner_text.{$key}.mobile_image", 'Choose this banner\'s image too, or clear the mobile image.');
            }
        }
    }

    /**
     * A browser empties file inputs when the form comes back with errors;
     * the cards read this to ask for their mobile image again.
     */
    protected function rememberChosenMobiles(Validator $validator): void
    {
        if ($validator->errors()->isEmpty() || $this->sectionType() !== HomeSectionType::HeroSlider) {
            return;
        }

        $cards = array_map(fn (int $id): string => "banner_text.{$id}", array_keys($this->savedMobileFiles()));
        foreach (array_keys($this->newMobileFiles()) as $position) {
            $cards[] = "new_banner_text.{$position}";
        }

        if ($cards !== []) {
            $this->session()->flash('mobile_photos_again', $cards);
        }
    }

    public function bannerMobiles(): BannerMobileImages
    {
        $removals = array_values(array_filter(
            $this->keptBannerIds() ?? [],
            fn (int $id): bool => $this->boolean("banner_text.{$id}.remove_mobile_image"),
        ));
        $new = array_map(fn (array $entry): UploadedFile => $entry[1], $this->newMobileFiles());

        return new BannerMobileImages($this->savedMobileFiles(), $removals, $new);
    }

    /**
     * @return array<int, UploadedFile> by kept saved banner id
     */
    private function savedMobileFiles(): array
    {
        $files = [];
        foreach ($this->keptBannerIds() ?? [] as $id) {
            $file = $this->file("banner_text.{$id}.mobile_image");
            if ($file instanceof UploadedFile) {
                $files[$id] = $file;
            }
        }

        return $files;
    }

    /**
     * The new cards' mobile files by the card's place, which is the place of
     * its banner file in `banner_files[]` (as newBannerTexts reads them).
     *
     * @return array<int, array{0: int|string, 1: UploadedFile}>
     */
    private function newMobileFiles(): array
    {
        $files = [];
        foreach (array_values(array_keys((array) $this->input('new_banner_text', []))) as $position => $key) {
            $file = $this->file("new_banner_text.{$key}.mobile_image");
            if ($file instanceof UploadedFile) {
                $files[$position] = [$key, $file];
            }
        }

        return $files;
    }
}
