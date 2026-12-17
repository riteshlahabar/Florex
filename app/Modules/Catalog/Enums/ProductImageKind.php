<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

/**
 * Where a product photo is shown. One main image per device; galleries hold
 * any number, in order. A product without mobile photos shows its desktop
 * photos on phones, cropped to fit.
 */
enum ProductImageKind: string
{
    case MainDesktop = 'main_desktop';
    case MainMobile = 'main_mobile';
    case GalleryDesktop = 'gallery_desktop';
    case GalleryMobile = 'gallery_mobile';

    public function isMain(): bool
    {
        return $this === self::MainDesktop || $this === self::MainMobile;
    }

    public function label(): string
    {
        return match ($this) {
            self::MainDesktop => 'Main desktop image',
            self::MainMobile => 'Main mobile image',
            self::GalleryDesktop => 'Desktop gallery',
            self::GalleryMobile => 'Mobile gallery',
        };
    }
}
