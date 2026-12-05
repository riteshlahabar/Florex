<?php

declare(strict_types=1);

namespace Florex\Content\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\ContactSubmission;
use Illuminate\Database\Eloquent\Builder;

/**
 * Messages from the storefront contact form, newest first.
 *
 * @extends SimpleTableSource<ContactSubmission>
 */
class ContactSubmissionAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return ContactSubmission::class;
    }

    protected function searchColumns(): array
    {
        return ['name', 'contact', 'order_number', 'message'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->latest('id');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->with('handler');

        if ($query->filter('state') !== null) {
            $builder->where('status', $query->filter('state'));
        }
    }

    /**
     * @param  array{status: string, handled_by: int|null, handled_at: mixed}  $attributes
     */
    public function recordHandling(ContactSubmission $submission, array $attributes): void
    {
        // handled_by / handled_at are staff-only columns, so they are not
        // fillable from the public form; forceFill keeps them off it.
        $submission->forceFill($attributes)->save();
    }
}
