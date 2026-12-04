<?php

declare(strict_types=1);

namespace Florex\Content\Enums;

enum MenuLocation: string
{
    case Header = 'header';
    case FooterAccount = 'footer_account';
    case FooterExplore = 'footer_explore';
    case FooterService = 'footer_service';
}
