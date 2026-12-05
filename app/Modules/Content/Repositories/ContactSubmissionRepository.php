<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use Florex\Content\Enums\ContactSubmissionStatus;
use Florex\Content\Models\ContactSubmission;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContactSubmissionRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ContactSubmission
    {
        return ContactSubmission::query()->create($attributes);
    }

    /**
     * The admin queue, oldest unhandled first - an unattended queue means
     * customers waiting on a reply.
     *
     * @return LengthAwarePaginator<int, ContactSubmission>
     */
    public function paginateByStatus(?ContactSubmissionStatus $status = null, int $perPage = 20): LengthAwarePaginator
    {
        return ContactSubmission::query()
            ->when($status instanceof ContactSubmissionStatus, fn ($query) => $query->where('status', $status))
            ->orderBy('created_at')
            ->paginate($perPage);
    }

    /**
     * For the sidebar badge: how many enquiries nobody has picked up.
     */
    public function countByStatus(ContactSubmissionStatus $status): int
    {
        return ContactSubmission::query()->where('status', $status)->count();
    }
}
