<?php

declare(strict_types=1);

namespace App\Support\Admin\Reports;

use App\Support\Admin\Column;
use App\Support\Admin\DataTable;
use App\Support\Money;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Models\AdminUser;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * A report: a list screen whose rows are added up over a range of days.
 *
 * On top of a DataTable it has the From and To filters, a line saying what the
 * figures count and which date the range goes by, and totals over every row. A
 * report gives its cells once, in `cells()`; the screen and the export both read
 * them there, so the two cannot disagree.
 *
 * **Who may see it** is checked here on every request, the export included, as
 * well as on the route. A column for some roles only is left out of `columns()`,
 * which is also what may be sorted and exported.
 */
abstract class ReportTable extends DataTable
{
    abstract protected function ability(): AdminAbility;

    /**
     * What the figures count, and which date the range goes by.
     */
    abstract protected function basis(): string;

    /**
     * One row's cells, by column key. Money as Money, so the screen writes ₹1,095
     * and the export 1095.00.
     *
     * @return array<string, Money|string|int|null>
     */
    abstract protected function cells(object $row): array;

    abstract protected function source(): ReportSource;

    /**
     * Figures over the whole range, shown above the table.
     *
     * @return array<string, Money|string|int> label => figure
     */
    protected function totals(): array
    {
        return [];
    }

    /**
     * Where a cell links to, by column key. Only to a page this role may open.
     *
     * @return array<string, string>
     */
    protected function links(object $row): array
    {
        return [];
    }

    public function boot(): void
    {
        if (! $this->may($this->ability())) {
            throw new AccessDeniedHttpException('Your role does not allow that.');
        }
    }

    public function render(): View
    {
        $table = parent::render()->getData();
        $table['rows']->through(fn (object $row): array => ['cells' => $this->cells($row), 'links' => $this->links($row)]);

        return view('admin.reports.table', [
            ...$table,
            'period' => $this->period()->label(),
            'basis' => $this->basis(),
            'totals' => $this->totals(),
        ]);
    }

    /**
     * "Clear the filters" empties them all; a report goes back to its usual days.
     */
    public function updatedFilters(): void
    {
        $this->filters = array_merge($this->defaultFilters(), $this->filters);

        parent::updatedFilters();
    }

    protected function may(AdminAbility $ability): bool
    {
        $admin = auth('admin')->user();

        return $admin instanceof AdminUser && $admin->can($ability);
    }

    protected function maySeeMoney(): bool
    {
        return $this->may(AdminAbility::ViewSales);
    }

    protected function period(): ReportPeriod
    {
        return ReportPeriod::fromFilters($this->filters);
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultFilters(): array
    {
        return ReportPeriod::lastDays()->filters();
    }

    /**
     * @return array<string, array{label: string, type: string}>
     */
    protected function periodFilters(): array
    {
        return [
            'from' => ['label' => 'From', 'type' => 'date'],
            'to' => ['label' => 'To', 'type' => 'date'],
        ];
    }

    /**
     * Which choice of a dropdown is on: the first one when nothing, or something
     * unknown, was chosen.
     *
     * @param  array<string, string>  $options  value => label
     */
    protected function chosen(string $key, array $options): string
    {
        $value = $this->filters[$key] ?? null;

        return is_string($value) && array_key_exists($value, $options) ? $value : (string) array_key_first($options);
    }

    /** No box: most reports are searched by nothing. */
    protected function searchPlaceholder(): string
    {
        return '';
    }

    protected function rowView(): string
    {
        return 'admin.reports.row';
    }

    protected function emptyMessage(): string
    {
        return 'Nothing to report in these days.';
    }

    protected function exportRow(mixed $row): array
    {
        $cells = $this->cells($row);

        return array_map(function (Column $column) use ($cells): string|int|null {
            $cell = $cells[$column->key] ?? null;

            return $cell instanceof Money ? $cell->rupees() : $cell;
        }, array_values($this->columns()));
    }

    /**
     * Money columns say their unit: a sheet holds bare numbers.
     */
    protected function exportHeadings(): array
    {
        $money = $this->moneyColumns();

        return array_map(
            fn (Column $column): string => $column->label.(in_array($column->key, $money, true) ? ' (INR)' : ''),
            array_values($this->columns()),
        );
    }

    /**
     * @return array<int, string> column keys
     */
    protected function moneyColumns(): array
    {
        return [];
    }

    /**
     * The days are in the name, as they are not in the sheet.
     */
    protected function exportFilename(): string
    {
        return parent::exportFilename().'-for-'.str_replace(' ', '-', $this->period()->label());
    }
}
