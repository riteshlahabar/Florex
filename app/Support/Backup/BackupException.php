<?php

declare(strict_types=1);

namespace App\Support\Backup;

use RuntimeException;

/**
 * A backup that could not be made or read. The message is emailed to staff, so
 * it never carries a password, a command's output or data.
 */
class BackupException extends RuntimeException {}
