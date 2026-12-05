<?php

declare(strict_types=1);

namespace Florex\Content\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Florex\Content\Actions\SaveHomeSectionAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Http\Livewire\Admin\HomeSectionsTable;
use Florex\Content\Repositories\Admin\HomeSectionAdminRepository;
use Florex\Content\Support\HomeSectionFields;

/**
 * Home sections from a sheet, matched on type and title - a section has no
 * other natural key. The config column is the export's JSON; it is passed
 * back through the same field builder as the form, so a hand-edited cell
 * cannot store keys the storefront does not read or unsafe HTML.
 */
final class HomeSectionImporter implements RowImporter
{
    public function __construct(
        private readonly SaveHomeSectionAction $save,
        private readonly HomeSectionAdminRepository $sections,
    ) {}

    public function headings(): array
    {
        return HomeSectionsTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:'.implode(',', array_column(HomeSectionType::cases(), 'value'))],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'status' => Flag::rule(),
            'config_json' => ['nullable', 'json'],
        ];
    }

    public function messages(): array
    {
        return ['type.in' => 'Type must be one of the homepage section types, e.g. product_carousel.',
            'config_json.json' => 'Config must be valid JSON.'];
    }

    public function save(array $row): void
    {
        $type = HomeSectionType::from((string) $row['type']);
        $config = json_decode((string) ($row['config_json'] ?? '{}'), true) ?: [];
        $form = HomeSectionFields::toForm($type, $config);

        $this->save->handle($this->sections->findByTypeAndTitle($type->value, $row['title'] ?? null), [
            'type' => $type,
            'title' => $row['title'] ?? null,
            'subtitle' => $row['subtitle'] ?? null,
            'sort_order' => (int) ($row['order'] ?? 0),
            'is_active' => isset($row['status']) ? Flag::parse($row['status']) : true,
            'config' => HomeSectionFields::toConfig($type, $form + ['selection' => $type === HomeSectionType::Testimonials ? 'auto_by_rating' : 'featured'],
                array_map('intval', (array) ($config['product_ids'] ?? []))),
        ]);
    }
}
