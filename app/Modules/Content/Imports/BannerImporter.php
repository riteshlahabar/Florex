<?php

declare(strict_types=1);

namespace Florex\Content\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use App\Support\Dates;
use App\Support\Rules\IstDateTime;
use App\Support\Rules\PublicImagePath;
use App\Support\Rules\SafeLink;
use Florex\Content\Actions\SaveBannerAction;
use Florex\Content\Http\Livewire\Admin\BannersTable;
use Florex\Content\Repositories\Admin\BannerAdminRepository;

/**
 * Banners from a sheet, matched on the heading.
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
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => ['required', new PublicImagePath],
            'button_label' => ['nullable', 'string', 'max:60'],
            'button_link' => ['nullable', 'string', 'max:255', new SafeLink],
            'starts' => ['nullable', new IstDateTime],
            'ends' => ['nullable', new IstDateTime],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return ['title.required' => 'Every row needs a heading.', 'image.required' => 'Every row needs an image path.'];
    }

    public function save(array $row): void
    {
        $this->save->handle($this->banners->findByTitle((string) $row['title']), [
            'title' => $row['title'], 'subtitle' => $row['subtitle'] ?? null, 'image' => $row['image'],
            'cta_text' => $row['button_label'] ?? null, 'cta_link' => $row['button_link'] ?? null,
            'starts_at' => isset($row['starts']) ? Dates::parseDateTime($row['starts']) : null,
            'ends_at' => isset($row['ends']) ? Dates::parseDateTime($row['ends']) : null,
            'sort_order' => (int) ($row['order'] ?? 0),
            'is_active' => isset($row['status']) ? Flag::parse($row['status']) : true,
        ]);
    }
}
