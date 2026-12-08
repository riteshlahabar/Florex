<?php

declare(strict_types=1);

namespace Florex\Content\Models;

use Florex\Content\Enums\SettingType;
use Florex\Content\Support\SettingSecret;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value', 'group', 'type'])]
class Setting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SettingType::class,
        ];
    }

    /**
     * The value as it may be shown: a table cell, an export column, a log line.
     *
     * A secret never reaches any of those - the SMTP password the sign-in codes
     * are sent with would otherwise be one CSV export away from a shared drive.
     */
    public function displayValue(): string
    {
        return $this->type->isSecret()
            ? SettingSecret::mask($this->value)
            : (string) $this->value;
    }
}
