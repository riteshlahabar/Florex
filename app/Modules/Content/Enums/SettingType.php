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
}
