<?php

declare(strict_types=1);

namespace Florex\Catalog\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\NamedRows;
use App\Support\Admin\Import\RowImporter;
use App\Support\Admin\UniqueName;
use Florex\Catalog\Actions\SaveColourAction;
use Florex\Catalog\Models\Colour;

/**
 * Colours from a sheet, matched on the slug when the sheet has one and on the
 * name otherwise.
 */
final class ColourImporter implements RowImporter
{
    public function __construct(private readonly SaveColourAction $save) {}

    public function headings(): array
    {
        return ['Colour', 'Slug', 'Hex', 'Order', 'Status'];
    }

    public function rules(): array
    {
        return [
            'colour' => ['required', 'string', 'min:2', 'max:60'],
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'hex' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return [
            'colour.required' => 'Every row needs a colour name.',
            'hex.required' => 'Every row needs a hex code like #b4245c.',
            'hex.regex' => 'Hex codes look like #b4245c.',
            'slug.regex' => 'A slug is lowercase letters, numbers and hyphens.',
            'order.integer' => 'Order is a whole number.',
        ];
    }

    public function save(array $row): void
    {
        $rows = new NamedRows(new UniqueName(Colour::class), 'colour');
        $existing = $rows->match($row['slug'] ?? null, (string) $row['colour']);
        $slug = $row['slug'] ?? $rows->slug($existing, (string) $row['colour']);

        $attributes = ['name' => $row['colour'], 'slug' => $slug, 'hex' => strtolower((string) $row['hex'])];

        if (($row['order'] ?? null) !== null) {
            $attributes['sort_order'] = (int) $row['order'];
        }

        if (($row['status'] ?? null) !== null) {
            $attributes['is_active'] = Flag::parse($row['status']);
        }

        $this->save->handle($existing, $attributes);
    }
}
