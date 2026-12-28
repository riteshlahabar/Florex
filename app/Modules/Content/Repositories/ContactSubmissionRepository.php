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

    /**
     * Messages whose contact is this mobile number, however it was typed
     * ("+91 98765 43210"). SQL narrows the rows down, PHP decides. An email is
     * left alone even when it contains the number: it was never proved.
     */
    public function deleteForPhone(string $phone): void
    {
        $digits = (string) preg_replace('/\D+/', '', $phone);

        if (strlen($digits) < 10) {
            return;
        }

        $ids = ContactSubmission::query()
            ->where('contact', 'like', '%'.implode('%', str_split($digits)).'%')
            ->pluck('contact', 'id')
            ->filter(fn (string $contact): bool => ! str_contains($contact, '@')
                && str_contains((string) preg_replace('/\D+/', '', $contact), $digits))
            ->keys();

        ContactSubmission::query()->whereKey($ids)->delete();
    }
}
