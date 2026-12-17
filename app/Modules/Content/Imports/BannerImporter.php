<?php

declare(strict_types=1);

namespace Florex\Content\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use App\Support\Dates;
use App\Support\Rules\IstDateTime;
use App\Support\Rules\PublicImagePath;
use App\Support\Rules\SafeLink;
use Closure;
use Florex\Content\Actions\SaveBannerAction;
use Florex\Content\Http\Livewire\Admin\BannersTable;
use Florex\Content\Repositories\Admin\BannerAdminRepository;
use Illuminate\Validation\Rule;

/**
 * New banners from a sheet. Import only - banners have no export.
 *
 * - Adds banners; never overwrites one. A row whose heading already exists is
 *   refused with a message, so an existing banner and its images are never
 *   changed by a sheet.
 * - Images cannot travel inside a CSV. The image columns name files already on
 *   the server (uploaded through a banner form, or shipped artwork), and each
 *   must exist - a typo would otherwise publish a broken slide.
 */
final class BannerImporter implements RowImporter
{
    public function __construct(private readonly SaveBannerAction $save, private readonly BannerAdminRepository $banners) {}

    public function headings(): array
    {
        return BannersTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', Rule::unique('banners', 'title')],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => ['required', new PublicImagePath, $this->fileExists()],
            'mobile_image' => ['nullable', new PublicImagePath, $this->fileExists()],
            'button_label' => ['nullable', 'string', 'max:60'],
            'button_link' => ['nullable', 'required_with:button_label', 'string', 'max:255', new SafeLink],
            'starts' => ['nullable', new IstDateTime],
            'ends' => ['nullable', new IstDateTime],
            'order' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Every row needs a heading.',
            'title.unique' => 'A banner with this heading already exists. Import only adds new banners - edit the existing one in the admin.',
            'image.required' => 'Every row needs a desktop image path.',
            'button_link.required_with' => 'A button label needs a link.',
            'order.required' => 'Every row needs a display order.',
        ];
    }

    public function save(array $row): void
    {
        // The unique rule refuses existing headings; this also covers the same
        // heading appearing twice in one sheet.
        if ($this->banners->findByTitle((string) $row['title']) !== null) {
            return;
        }

        $this->save->handle(null, [
            'title' => $row['title'], 'subtitle' => $row['subtitle'] ?? null,
            'image' => $row['image'], 'mobile_image' => $row['mobile_image'] ?? null,
            'cta_text' => $row['button_label'] ?? null, 'cta_link' => $row['button_link'] ?? null,
            'starts_at' => isset($row['starts']) ? Dates::parseDateTime($row['starts']) : null,
            'ends_at' => isset($row['ends']) ? Dates::parseDateTime($row['ends']) : null,
            'sort_order' => (int) $row['order'],
            'is_active' => isset($row['status']) ? Flag::parse($row['status']) : true,
        ]);
    }

    private function fileExists(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && $value !== '' && ! is_file(public_path($value))) {
                $fail("No image file at {$value}. Upload it on a banner form first, or fix the path.");
            }
        };
    }
}
