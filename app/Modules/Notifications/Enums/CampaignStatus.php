<?php

declare(strict_types=1);

namespace Florex\Notifications\Enums;

/**
 * Where a campaign is. Only a draft can be changed or deleted. `Stopped` means
 * the sending broke off part way; staff can send the rest.
 */
enum CampaignStatus: string
{
    case Draft = 'draft';
    case Sending = 'sending';
    case Sent = 'sent';
    case Stopped = 'stopped';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sending => 'Sending',
            self::Sent => 'Sent',
            self::Stopped => 'Stopped part way',
        };
    }

    /** Cuba badge colour. */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'badge-light-secondary',
            self::Sending => 'badge-light-info',
            self::Sent => 'badge-light-success',
            self::Stopped => 'badge-light-danger',
        };
    }

    public function canBeSent(): bool
    {
        return $this === self::Draft || $this === self::Stopped;
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}
