<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Illuminate\Database\QueryException;
use Illuminate\View\ViewException;
use Throwable;

/**
 * What may be told about an error by email: its type and its place in the code.
 * Never its message, which can hold SQL with a customer's details, an address
 * or a key. The message is in the log on the server.
 */
final readonly class ErrorSummary
{
    private function __construct(
        public string $type,
        public string $place,
    ) {}

    public static function of(Throwable $error): self
    {
        // A Blade view wraps the error that really happened.
        while ($error instanceof ViewException && $error->getPrevious() !== null) {
            $error = $error->getPrevious();
        }

        // An anonymous class carries its file path after a zero byte.
        $type = explode("\0", $error::class)[0];

        if ($error instanceof QueryException) {
            $type .= ' (SQLSTATE '.preg_replace('/[^A-Za-z0-9]/', '', (string) $error->getCode()).')';
        }

        return new self($type, self::placeOf($error));
    }

    /**
     * The same type at the same place is the same error.
     */
    public function group(): string
    {
        return md5($this->type.'|'.$this->place);
    }

    /**
     * The last line of our own code before it went wrong. Without this every
     * failed query would come from the same line of the framework.
     */
    private static function placeOf(Throwable $error): string
    {
        $frames = [['file' => $error->getFile(), 'line' => $error->getLine()], ...$error->getTrace()];

        foreach ($frames as $frame) {
            $path = self::relative(self::sourceOf($frame['file'] ?? ''));

            if (preg_match('#^(app|routes|database|config|resources|bootstrap)/#', $path) === 1) {
                return $path.':'.($frame['line'] ?? 0);
            }
        }

        return self::relative($error->getFile()).':'.$error->getLine();
    }

    /**
     * A page runs from a compiled copy that ends with the path of its Blade view.
     * Without this, errors in all pages would look like the same one. The line
     * is that of the copy, which is the same or close to it.
     */
    private static function sourceOf(string $file): string
    {
        if (preg_match('#[/\\\\]framework[/\\\\]views[/\\\\][^/\\\\]+\.php$#', $file) !== 1 || ! is_file($file)) {
            return $file;
        }

        return preg_match('#/\*\*PATH (.+?) ENDPATH\*\*/#', (string) file_get_contents($file), $found) === 1 ? $found[1] : $file;
    }

    private static function relative(string $file): string
    {
        $file = str_replace('\\', '/', $file);
        $base = str_replace('\\', '/', base_path()).'/';

        return str_starts_with($file, $base) ? substr($file, strlen($base)) : basename($file);
    }
}
