<?php

declare(strict_types=1);

namespace App\Support\Backup;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Connection;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\ExceptionInterface as ProcessException;

/**
 * Writes the whole database to a compressed SQL file with mysqldump. The
 * password goes in an options file only this user can read, deleted straight
 * after: on a command line every user of the server could see it.
 */
class MySqlDump
{
    public const OPTIONS_PREFIX = 'mysqldump-options-';

    private const TIMEOUT_SECONDS = 3600;

    public function __construct(private readonly Config $config) {}

    /**
     * @throws BackupException
     */
    public function write(Connection $connection, string $target): void
    {
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new BackupException('Only a MySQL or MariaDB database can be backed up.');
        }

        if (! function_exists('proc_open')) {
            throw new BackupException('The hosting has switched off proc_open for PHP, so mysqldump cannot run. Ask the hosting company to allow it.');
        }

        $options = $this->writeOptionsFile($connection, dirname($target));

        try {
            $this->dump($options, $connection->getDatabaseName(), $target);
        } finally {
            @unlink($options);
        }
    }

    private function dump(string $options, string $database, string $target): void
    {
        $file = @gzopen($target, 'wb6');

        if ($file === false) {
            throw new BackupException('The database backup file could not be created.');
        }

        $errors = '';

        try {
            $result = Process::timeout(self::TIMEOUT_SECONDS)->quietly()->run([
                (string) $this->config->get('backup.mysqldump'),
                '--defaults-file='.$options,
                // One moment in time, without locking the shop.
                '--single-transaction',
                '--quick',
                // Needs a right that shared hosting does not give.
                '--no-tablespaces',
                '--hex-blob',
                '--default-character-set=utf8mb4',
                $database,
            ], function (string $type, string $output) use ($file, &$errors): void {
                if ($type === 'err') {
                    $errors = substr($errors.$output, 0, 2000);
                } elseif (gzwrite($file, $output) !== strlen($output)) {
                    throw new BackupException('The database backup could not be written. The disk may be full.');
                }
            });
        } catch (ProcessTimedOutException) {
            throw new BackupException('mysqldump took longer than an hour and was stopped.');
        } catch (ProcessException) {
            throw new BackupException('mysqldump could not be started. If it was not found, set MYSQLDUMP_PATH.');
        } finally {
            $closed = gzclose($file);
        }

        if ($result->failed()) {
            Log::error('mysqldump failed.', ['exit_code' => $result->exitCode(), 'output' => trim($errors)]);

            throw new BackupException('mysqldump failed. If it was not found, set MYSQLDUMP_PATH.');
        }

        if (! $closed) {
            throw new BackupException('The database backup could not be written. The disk may be full.');
        }
    }

    private function writeOptionsFile(Connection $connection, string $folder): string
    {
        $socket = (string) $connection->getConfig('unix_socket');
        $host = (string) $connection->getConfig('host');

        // Where PHP itself connects for "localhost", when nothing else is set.
        if ($socket === '' && $host === 'localhost') {
            $socket = (string) ini_get('pdo_mysql.default_socket');
        }

        $lines = ['[client]'];

        foreach (array_filter([
            'host' => $host,
            'port' => (string) $connection->getConfig('port'),
            'socket' => $socket,
            'user' => (string) $connection->getConfig('username'),
            'password' => (string) $connection->getConfig('password'),
        ], fn (string $value): bool => $value !== '') as $name => $value) {
            $lines[] = $name.'="'.self::escape($value).'"';
        }

        $path = $folder.'/'.self::OPTIONS_PREFIX.bin2hex(random_bytes(8));
        $before = umask(0077);

        try {
            $written = @file_put_contents($path, implode("\n", $lines)."\n");
        } finally {
            umask($before);
        }

        if ($written === false) {
            throw new BackupException('The backup folder is not writable.');
        }

        return $path;
    }

    private static function escape(string $value): string
    {
        return strtr($value, ['\\' => '\\\\', '"' => '\\"', "\n" => '\\n', "\r" => '\\r', "\t" => '\\t']);
    }
}
