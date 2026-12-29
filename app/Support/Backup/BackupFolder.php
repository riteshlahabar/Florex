<?php

declare(strict_types=1);

namespace App\Support\Backup;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * The folder backups are kept in. A file is written as `.partial` and gets its
 * real name only after it was checked, so every file listed here is a good one.
 */
class BackupFolder
{
    private const PARTIAL = '.partial';

    private const TIME = 'Y-m-d-His';

    /** What a stopped run can leave behind is removed after this long. */
    private const LEFTOVER_SECONDS = 86400;

    public function __construct(private readonly Config $config) {}

    /**
     * Creates the folder, readable by this user only.
     *
     * @throws BackupException when a browser could reach it, or it is not writable
     */
    public function prepare(): void
    {
        $path = $this->path();

        $this->refuseWebFolder($path);

        if (! is_dir($path) && ! @mkdir($path, 0700, true) && ! is_dir($path)) {
            throw new BackupException('The backup folder could not be created. Check BACKUP_PATH.');
        }

        // Again on the real folder: the path may pass through a link.
        $this->refuseWebFolder((string) realpath($path));

        @chmod($path, 0700);

        if (! is_writable($path)) {
            throw new BackupException('The backup folder is not writable.');
        }

        // A second lock, should a web server ever be pointed at it.
        if (! is_file($path.'/.htaccess')) {
            @file_put_contents($path.'/.htaccess', "Require all denied\n");
        }

        $this->removeLeftovers();
    }

    public function path(): string
    {
        return rtrim(str_replace('\\', '/', (string) $this->config->get('backup.path')), '/');
    }

    public function pathTo(string $name): string
    {
        return $this->path().'/'.$name;
    }

    /**
     * Where a new backup is written until it has been checked.
     */
    public function partial(BackupKind $kind): string
    {
        $time = CarbonImmutable::now(Dates::TIMEZONE)->format(self::TIME);

        return $this->pathTo("florex-{$kind->value}-{$time}.{$kind->extension()}".self::PARTIAL);
    }

    /**
     * Gives a checked backup its real name, and returns that name.
     */
    public function publish(string $partial): string
    {
        $final = substr($partial, 0, -strlen(self::PARTIAL));

        @chmod($partial, 0600);

        if (! @rename($partial, $final)) {
            throw new BackupException('The finished backup could not be renamed.');
        }

        return basename($final);
    }

    /**
     * The good backups of one kind, newest first.
     *
     * @return array<string, CarbonImmutable> file name => when it was made
     */
    public function all(BackupKind $kind): array
    {
        $found = [];
        $pattern = '/^florex-'.$kind->value.'-(\d{4}-\d{2}-\d{2}-\d{6})\.'.preg_quote($kind->extension(), '/').'$/';

        foreach (is_dir($this->path()) ? (scandir($this->path()) ?: []) : [] as $name) {
            if (preg_match($pattern, $name, $match) === 1 && (int) @filesize($this->pathTo($name)) > 0) {
                $found[$name] = CarbonImmutable::createFromFormat('!'.self::TIME, $match[1], Dates::TIMEZONE);
            }
        }

        arsort($found);

        return $found;
    }

    public function delete(string $name): void
    {
        @unlink($this->pathTo(basename($name)));
    }

    /**
     * Files of a run that was killed: half a backup, or the options file that
     * mysqldump reads the password from.
     */
    private function removeLeftovers(): void
    {
        $leftovers = array_merge(
            glob($this->path().'/florex-*'.self::PARTIAL.'*') ?: [],
            glob($this->path().'/'.MySqlDump::OPTIONS_PREFIX.'*') ?: [],
        );

        foreach ($leftovers as $file) {
            if ((int) @filemtime($file) < time() - self::LEFTOVER_SECONDS) {
                @unlink($file);
            }
        }
    }

    private function refuseWebFolder(string $path): void
    {
        $path = str_replace('\\', '/', $path).'/';
        $public = str_replace('\\', '/', (string) (realpath(public_path()) ?: public_path())).'/';

        if (preg_match('#^(/|[A-Za-z]:/)#', $path) !== 1) {
            throw new BackupException('BACKUP_PATH must be a full path, starting at the top folder.');
        }

        if (stripos($path, $public) === 0 || stripos($path, '/public_html/') !== false) {
            throw new BackupException('The backup folder is inside a website folder. Set BACKUP_PATH to a folder outside it.');
        }
    }
}
