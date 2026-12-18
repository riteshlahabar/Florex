<?php

declare(strict_types=1);

namespace Florex\Content\Enums;

/**
 * How a setting value is stored and how the admin edits it.
 */
enum SettingType: string
{
    case String = 'string';
    case Text = 'text';
    case Boolean = 'boolean';
    case Integer = 'integer';
    case Image = 'image';
    case Json = 'json';

    /**
     * A credential. Encrypted at rest, never rendered back into the form, and
     * left untouched when the field is submitted blank - so saving the mail
     * group without retyping the SMTP password does not wipe it.
     */
    case Password = 'password';

    /**
     * A fixed list of values, declared in SettingOptions. Used where a free
     * string would let the admin break a driver name - the mailer and the
     * encryption mode.
     */
    case Select = 'select';

    /**
     * What a value of this type is, completing "The value must be ...".
     */
    public function label(): string
    {
        return match ($this) {
            self::String, self::Text, self::Password => 'text in the allowed format and length',
            self::Boolean => '1 for on or 0 for off',
            self::Integer => 'a whole number in the allowed range',
            self::Image => 'an image path on this site',
            self::Json => 'valid JSON',
            self::Select => 'one of the listed options',
        };
    }

    /**
     * Whether the value is a secret: masked in the panel, encrypted in the row.
     */
    public function isSecret(): bool
    {
        return $this === self::Password;
    }
}
