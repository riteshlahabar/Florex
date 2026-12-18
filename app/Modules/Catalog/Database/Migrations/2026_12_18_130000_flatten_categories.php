<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sub-categories removed (owner, 18-12-2026): products are narrowed by colour,
 * so categories become one flat level.
 *
 * 1. Every product in a sub-category moves to its top-level category.
 * 2. Offers and homepage sections that chose a sub-category choose that
 *    top-level category instead.
 * 3. The sub-category rows are deleted and `categories.parent_id` dropped.
 * 4. Names become unique across all categories. If two top-level categories
 *    already share a name (ignoring case) the unique index is skipped and a
 *    warning is written; rename one and the application rule still holds.
 *
 * Down puts back an empty nullable `parent_id`; deleted sub-categories and the
 * moves are not undone.
 */
return new class extends Migration
{
    private const NAME_INDEX = 'categories_name_unique';

    /** @var array<string, string> table => JSON column holding `category_ids` */
    private const SELECTIONS = ['offers' => 'selection_config', 'home_sections' => 'config'];

    public function up(): void
    {
        if (! Schema::hasColumn('categories', 'parent_id')) {
            return;
        }

        $roots = $this->rootOfEverySubCategory();

        DB::transaction(function () use ($roots): void {
            foreach ($roots as $subCategoryId => $rootId) {
                DB::table('products')->where('category_id', $subCategoryId)->update(['category_id' => $rootId]);
            }

            foreach (self::SELECTIONS as $table => $column) {
                $this->remapSelections($table, $column, $roots);
            }

            // Children first, so no row is left pointing at a deleted parent.
            foreach (array_reverse(array_keys($roots)) as $subCategoryId) {
                DB::table('categories')->where('id', $subCategoryId)->delete();
            }
        });

        if (DB::connection()->getDriverName() === 'sqlite') {
            // SQLite drops a column by rebuilding the table, and inside a
            // transaction its products' foreign keys cannot be switched off -
            // only deferred to the commit, when they hold again.
            DB::statement('PRAGMA defer_foreign_keys = ON');
        }

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
        });

        $this->addUniqueNameIndex();
    }

    public function down(): void
    {
        if (Schema::hasIndex('categories', self::NAME_INDEX)) {
            Schema::table('categories', fn (Blueprint $table) => $table->dropUnique(self::NAME_INDEX));
        }

        if (! Schema::hasColumn('categories', 'parent_id')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->foreignId('parent_id')->nullable()->after('id')->constrained('categories')->nullOnDelete();
            });
        }
    }

    /**
     * `sub-category id => top-level id`, deepest first. The old forms refused a
     * cycle; should one exist anyway, the walk stops rather than looping.
     *
     * @return array<int, int>
     */
    private function rootOfEverySubCategory(): array
    {
        $parents = DB::table('categories')->pluck('parent_id', 'id')->all();
        $roots = [];
        $depths = [];

        foreach ($parents as $id => $parentId) {
            if ($parentId === null) {
                continue;
            }

            $seen = [(int) $id => true];
            $current = (int) $parentId;

            while (($parents[$current] ?? null) !== null && ! isset($seen[$current])) {
                $seen[$current] = true;
                $current = (int) $parents[$current];
            }

            $roots[(int) $id] = $current;
            $depths[(int) $id] = count($seen);
        }

        uksort($roots, fn (int $a, int $b): int => $depths[$a] <=> $depths[$b]);

        return $roots;
    }

    /**
     * @param  array<int, int>  $roots
     */
    private function remapSelections(string $table, string $column, array $roots): void
    {
        if ($roots === [] || ! Schema::hasTable($table)) {
            return;
        }

        foreach (DB::table($table)->whereNotNull($column)->get(['id', $column]) as $row) {
            $config = json_decode((string) $row->{$column}, true);

            if (! is_array($config)) {
                continue;
            }

            $changed = false;

            foreach (['category_ids', 'category_id'] as $key) {
                if (! array_key_exists($key, $config)) {
                    continue;
                }

                $remapped = $this->remap($config[$key], $roots);
                $changed = $changed || $remapped !== $config[$key];
                $config[$key] = $remapped;
            }

            if ($changed) {
                DB::table($table)->where('id', $row->id)->update([$column => json_encode($config)]);
            }
        }
    }

    /**
     * @param  array<int, int>  $roots
     */
    private function remap(mixed $value, array $roots): mixed
    {
        if (is_array($value)) {
            return array_values(array_unique(array_map(fn (mixed $id): mixed => $this->remap($id, $roots), $value)));
        }

        return is_numeric($value) && isset($roots[(int) $value]) ? $roots[(int) $value] : $value;
    }

    private function addUniqueNameIndex(): void
    {
        $duplicates = DB::table('categories')
            ->selectRaw('lower(name) as lowered')
            ->groupByRaw('lower(name)')
            ->havingRaw('count(*) > 1')
            ->pluck('lowered')
            ->all();

        if ($duplicates !== []) {
            fwrite(STDERR, 'Categories share a name, so no unique index was added: '.implode(', ', $duplicates)
                .". Rename them, then add the index by hand.\n");

            return;
        }

        try {
            Schema::table('categories', fn (Blueprint $table) => $table->unique('name', self::NAME_INDEX));
        } catch (QueryException $refused) {
            // MySQL collations also treat some accents and trailing spaces as equal.
            fwrite(STDERR, 'No unique index on category names: '.$refused->getMessage()."\n");
        }
    }
};
