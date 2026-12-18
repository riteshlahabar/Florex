<?php

declare(strict_types=1);

namespace App\Support\Images;

use App\Support\Exceptions\DomainRuleException;

/**
 * The server could not write the uploaded file - almost always a missing write
 * permission on public/uploads. Shown on the form instead of an error page.
 */
final class ImageNotSavedException extends DomainRuleException
{
    public static function notWritable(\Throwable $previous): self
    {
        return new self('The photo could not be saved, because the server cannot write to its uploads folder. Nothing was changed. Ask your developer to check the folder permission.', previous: $previous);
    }

    public function errorCode(): string
    {
        return 'IMAGE_NOT_SAVED';
    }
}
