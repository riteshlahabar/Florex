<?php

declare(strict_types=1);

namespace Florex\Admin\Data;

use Florex\Admin\Enums\AuditType;

/**
 * One changed field of one record, for the change log. The values are what an
 * admin would read on the screen; null is "nothing there".
 *
 * A password, key or token goes through `secret()`, which has no way to be given
 * the value. A customer is named by number only.
 */
final readonly class AuditEntry
{
    private const string SECRET = 'Changed (value not kept)';

    private function __construct(
        public AuditType $type,
        public int $recordId,
        public string $record,
        public string $field,
        public ?string $old,
        public ?string $new,
    ) {}

    public static function change(AuditType $type, int $recordId, string $record, string $field, ?string $old, ?string $new): self
    {
        return new self($type, $recordId, $record, $field, $old, $new);
    }

    public static function secret(AuditType $type, int $recordId, string $record, string $field): self
    {
        return new self($type, $recordId, $record, $field, null, self::SECRET);
    }

    public function isChange(): bool
    {
        return $this->old !== $this->new;
    }
}
