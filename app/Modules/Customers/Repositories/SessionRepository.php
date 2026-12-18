<?php

declare(strict_types=1);

namespace Florex\Customers\Repositories;

use Illuminate\Support\Facades\DB;

/**
 * The storefront's database sessions, as far as one customer is concerned.
 *
 * Laravel's database session handler stamps each row with the signed-in
 * customer's id, so deleting by user_id signs that customer out of every
 * browser at once. With another session driver (array in tests, file
 * locally) the table is empty and this is a harmless no-op.
 */
class SessionRepository
{
    public function deleteForUser(int $userId): int
    {
        return DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $userId)
            ->delete();
    }
}
