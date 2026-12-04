<?php

declare(strict_types=1);

namespace App\Support\Exceptions;

use RuntimeException;

/**
 * A business rule refused the request.
 *
 * Every subclass carries a stable error code and, where the failure belongs to
 * one input, the field name - so the API can return the documented envelope and
 * the web forms can show the message inline on the offending field.
 */
abstract class DomainRuleException extends RuntimeException
{
    /**
     * Stable code the clients switch on. Never renumbered, never reworded.
     */
    abstract public function errorCode(): string;

    /**
     * The input this failure belongs to, if any.
     */
    public function field(): ?string
    {
        return null;
    }

    /**
     * The documented error envelope body.
     *
     * @return array{code: string, message: string, errors?: array<string, array<int, string>>}
     */
    public function toErrorArray(): array
    {
        $body = [
            'code' => $this->errorCode(),
            'message' => $this->getMessage(),
        ];

        if ($this->field() !== null) {
            $body['errors'] = [$this->field() => [$this->getMessage()]];
        }

        return $body;
    }
}
