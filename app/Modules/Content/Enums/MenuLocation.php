<?php

declare(strict_types=1);

namespace Florex\Content\Enums;

enum MenuLocation: string
{
    case Header = 'header';
    case FooterAccount = 'footer_account';
    case FooterExplore = 'footer_explore';
    case FooterService = 'footer_service';

    /**
     * Where the menu sits, as the admin reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Header => 'Header',
            self::FooterAccount => 'Footer, account column',
            self::FooterExplore => 'Footer, explore column',
            self::FooterService => 'Footer, customer service column',
        };
    }
}
