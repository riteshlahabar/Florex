<?php

declare(strict_types=1);

namespace Florex\Offers\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\NamedRows;
use App\Support\Admin\Import\RowImporter;
use App\Support\Admin\UniqueName;
use App\Support\Dates;
use App\Support\Rules\IstDateTime;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Offers\Actions\SaveOfferAction;
use Florex\Offers\Http\Livewire\Admin\OffersTable;
use Florex\Offers\Models\Offer;
use Illuminate\Validation\ValidationException;

/**
 * Offers from a sheet, matched on the slug when the sheet has one and on the
 * title otherwise. Banner and description are not in
 * the sheet and are kept as they are; set them on the offer's form.
 */
final class OfferImporter implements RowImporter
{
    public function __construct(
        private readonly SaveOfferAction $save,
        private readonly ProductAdminRepository $products,
    ) {}

    public function headings(): array
    {
        return OffersTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'selection' => ['required', 'in:manual,category,newest,featured'],
            'products_skus' => ['nullable', 'required_if:selection,manual', 'string'],
            'category_ids' => ['nullable', 'required_if:selection,category', 'regex:/^\d+(\s*,\s*\d+)*$/'],
            'starts' => ['nullable', new IstDateTime],
            'ends' => ['nullable', new IstDateTime],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Every row needs a title.',
            'selection.in' => 'Selection is manual, category, newest or featured.',
            'products_skus.required_if' => 'A manual offer needs its products\' SKUs.',
            'category_ids.required_if' => 'A category offer needs category ids.',
            'category_ids.regex' => 'Category ids are numbers separated by commas.',
        ];
    }

    public function save(array $row): void
    {
        $rows = new NamedRows(new UniqueName(Offer::class, 'title'), 'offer');
        $existing = $rows->match($row['slug'] ?? null, (string) $row['title']);
        $slug = $row['slug'] ?? $rows->slug($existing, (string) $row['title']);
        $skus = array_values(array_filter(array_map('trim', explode(',', strtoupper((string) ($row['products_skus'] ?? ''))))));
        $bySku = $this->products->idsBySku($skus);

        if ($row['selection'] === 'manual' && ($missing = array_diff($skus, array_keys($bySku))) !== []) {
            throw ValidationException::withMessages(['file' => "Offer {$slug}: no product has the SKU ".implode(', ', $missing).'.']);
        }

        $this->save->handle(
            $existing,
            [
                'title' => $row['title'],
                'slug' => $slug,
                'selection_type' => $row['selection'],
                'starts_at' => isset($row['starts']) ? Dates::parseDateTime($row['starts']) : null,
                'ends_at' => isset($row['ends']) ? Dates::parseDateTime($row['ends']) : null,
                'sort_order' => (int) ($row['order'] ?? 0),
                'is_active' => isset($row['status']) ? Flag::parse($row['status']) : true,
            ],
            array_map(fn (string $sku): int => $bySku[$sku], $skus),
            array_map('intval', array_filter(array_map('trim', explode(',', (string) ($row['category_ids'] ?? ''))))),
        );
    }
}
