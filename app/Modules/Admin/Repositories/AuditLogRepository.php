<?php

declare(strict_types=1);

namespace Florex\Admin\Repositories;

use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Admin\Data\AuditEntry;
use Florex\Admin\Enums\AuditType;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Adds to the change log and reads it back. Nothing here changes a line.
 *
 * @extends SimpleTableSource<AuditLog>
 */
class AuditLogRepository extends SimpleTableSource
{
    /** The staff filter's value for a change made by a command on the server. */
    public const string SERVER = 'server';

    public const string SERVER_LABEL = 'Server command';

    private const int ROWS_PER_INSERT = 200;

    /**
     * @param  array<int, AuditEntry>  $entries
     */
    public function add(array $entries, ?int $adminUserId): void
    {
        $now = now();

        foreach (array_chunk($entries, self::ROWS_PER_INSERT) as $chunk) {
            AuditLog::query()->insert(array_map(fn (AuditEntry $entry): array => [
                'admin_user_id' => $adminUserId,
                'type' => $entry->type->value,
                'record_id' => $entry->recordId,
                'record' => $entry->record,
                'field' => $entry->field,
                'old_value' => $entry->old,
                'new_value' => $entry->new,
                'created_at' => $now,
            ], $chunk));
        }
    }

    /**
     * Everybody who may appear in the log, switched-off people too.
     *
     * @return array<int|string, string> id => name
     */
    public function staffOptions(): array
    {
        return AdminUser::query()->orderBy('name')->orderBy('id')->pluck('name', 'id')->all()
            + [self::SERVER => self::SERVER_LABEL];
    }

    protected function model(): string
    {
        return AuditLog::class;
    }

    protected function searchColumns(): array
    {
        return ['record', 'field'];
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('id');
    }

    /**
     * What cannot be read is ignored, so the list does not empty while somebody
     * is typing a date.
     */
    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        // As a column, so the list can be sorted by it.
        $builder->withAggregate('adminUser as admin_name', 'name');

        $type = AuditType::tryFrom($this->text($query, 'type'));
        if ($type !== null) {
            $builder->where('type', $type);
        }

        $staff = $this->text($query, 'staff');
        if ($staff === self::SERVER) {
            $builder->whereNull('admin_user_id');
        } elseif (ctype_digit($staff)) {
            $builder->where('admin_user_id', (int) $staff);
        }

        $from = $this->date($query, 'from');
        if ($from !== null) {
            $builder->where('created_at', '>=', $from);
        }

        $to = $this->date($query, 'to');
        if ($to !== null) {
            $builder->where('created_at', '<', $to->addDay());
        }
    }

    private function date(TableQuery $query, string $key): ?CarbonImmutable
    {
        try {
            return Dates::parseDate($this->text($query, $key));
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function text(TableQuery $query, string $key): string
    {
        $value = $query->filter($key);

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
