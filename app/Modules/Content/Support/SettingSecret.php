<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * The two ends of a secret setting: encrypted going into the row, decrypted
 * coming back out for the service that needs it.
 *
 * Both sides live here so there is exactly one place that knows a secret
 * setting is not stored as the admin typed it. A value that will not decrypt -
 * a row edited straight in the database, or one written before the application
 * key changed - reads back as null rather than as a corrupt password the mail
 * transport would then fail on with an unreadable error.
 */
final class SettingSecret
{
    private const MASK = '••••••••';

    public static function encrypt(string $plain): string
    {
        return Crypt::encryptString($plain);
    }

    public static function decrypt(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }
    }

    /**
     * What a secret looks like anywhere it is displayed - the settings table,
     * an export, a log line. The stored ciphertext is never shown: it is long
     * enough to look like data worth copying, and it is.
     */
    public static function mask(?string $stored): string
    {
        return $stored === null || $stored === '' ? 'not set' : self::MASK;
    }

    private function __construct() {}
}
