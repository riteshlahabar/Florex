<?php

declare(strict_types=1);

namespace Florex\Content\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use Florex\Content\Actions\SavePageAction;
use Florex\Content\Http\Livewire\Admin\PagesTable;
use Florex\Content\Http\Requests\Admin\PageRequest;
use Florex\Content\Repositories\Admin\PageAdminRepository;
use Illuminate\Validation\ValidationException;

/**
 * Pages from a sheet, matched on slug. The body goes through SavePageAction,
 * so it is cleaned exactly like a form save.
 */
final class PageImporter implements RowImporter
{
    public function __construct(private readonly SavePageAction $save, private readonly PageAdminRepository $pages) {}

    public function headings(): array
    {
        return PagesTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'status' => Flag::rule(),
            'body' => ['nullable', 'string', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return ['title.required' => 'Every row needs a title.', 'slug.required' => 'Every row needs a slug.',
            'slug.regex' => 'A slug is lowercase letters, numbers and hyphens.'];
    }

    public function save(array $row): void
    {
        $existing = $this->pages->findBySlug((string) $row['slug']);

        if ($existing === null && in_array($row['slug'], PageRequest::RESERVED, true)) {
            throw ValidationException::withMessages(['file' => "The address /{$row['slug']} is already used by the shop."]);
        }

        $this->save->handle($existing, [
            'title' => $row['title'], 'slug' => $row['slug'], 'body' => $row['body'] ?? null,
            'meta_title' => $row['meta_title'] ?? null, 'meta_description' => $row['meta_description'] ?? null,
            'is_published' => isset($row['status']) ? Flag::parse($row['status']) : true,
        ]);
    }
}
