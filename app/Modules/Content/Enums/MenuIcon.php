<?php

declare(strict_types=1);

namespace Florex\Content\Enums;

/**
 * The icons a menu link may show beside its text.
 *
 * A fixed set rather than free text, so the admin picks from a list and a typo
 * cannot draw a broken icon in the header. The storefront draws each one from
 * `components/storefront/menu-icon`; the app maps the same names to its own.
 */
enum MenuIcon: string
{
    case Home = 'home';
    case Shop = 'shop';
    case Categories = 'categories';
    case Offers = 'offers';
    case About = 'about';
    case Contact = 'contact';
    case Flower = 'flower';
    case Heart = 'heart';
    case User = 'user';
    case Cart = 'cart';
    case Delivery = 'delivery';
    case Help = 'help';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'Home',
            self::Shop => 'Shopping bag',
            self::Categories => 'Grid (categories)',
            self::Offers => 'Tag (offers)',
            self::About => 'Info',
            self::Contact => 'Phone',
            self::Flower => 'Flower',
            self::Heart => 'Heart',
            self::User => 'Person',
            self::Cart => 'Cart',
            self::Delivery => 'Delivery van',
            self::Help => 'Question mark',
        };
    }
}
