<?php

declare(strict_types=1);

namespace Florex\Content\Imports;

use App\Support\Admin\Import\Flag;
use App\Support\Admin\Import\RowImporter;
use App\Support\Rules\SafeLink;
use Florex\Content\Actions\SaveMenuItemAction;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Http\Livewire\Admin\MenuItemsTable;
use Florex\Content\Repositories\Admin\MenuAdminRepository;
use Illuminate\Validation\ValidationException;

/**
 * Menu links from a sheet, matched on menu, label and parent. A parent must
 * be on an earlier row or already in the menu.
 */
final class MenuItemImporter implements RowImporter
{
    public function __construct(
        private readonly SaveMenuItemAction $save,
        private readonly MenuAdminRepository $menus,
    ) {}

    public function headings(): array
    {
        return MenuItemsTable::HEADINGS;
    }

    public function rules(): array
    {
        return [
            'menu' => ['required', 'in:'.implode(',', array_column(MenuLocation::cases(), 'value'))],
            'label' => ['required', 'string', 'max:80'],
            'url' => ['required', 'string', 'max:255', new SafeLink],
            'parent' => ['nullable', 'string', 'max:80', 'different:label'],
            'order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'status' => Flag::rule(),
        ];
    }

    public function messages(): array
    {
        return ['menu.in' => 'Menu is one of: '.implode(', ', array_column(MenuLocation::cases(), 'value')).'.',
            'label.required' => 'Every row needs a label.', 'url.required' => 'Every row needs a URL.'];
    }

    public function save(array $row): void
    {
        $menu = $this->menus->findMenuByLocation((string) $row['menu']);

        if ($menu === null) {
            throw ValidationException::withMessages(['file' => "The {$row['menu']} menu does not exist yet."]);
        }

        $parentId = null;
        if (isset($row['parent'])) {
            $parentId = $this->menus->findItem($menu->id, (string) $row['parent'], null)?->id;

            if ($parentId === null) {
                throw ValidationException::withMessages(['file' => "The parent link \"{$row['parent']}\" is not in the {$row['menu']} menu."]);
            }
        }

        $this->save->handle($this->menus->findItem($menu->id, (string) $row['label'], $parentId), [
            'menu_id' => $menu->id, 'parent_id' => $parentId, 'label' => $row['label'], 'url' => $row['url'],
            'sort_order' => (int) ($row['order'] ?? 0),
            'is_active' => isset($row['status']) ? Flag::parse($row['status']) : true,
        ]);
    }
}
