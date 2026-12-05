<?php

declare(strict_types=1);

use Florex\Admin\Enums\AdminAbility;

/*
|--------------------------------------------------------------------------
| Admin navigation
|--------------------------------------------------------------------------
|
| The sidebar, as data. Cuba ships a 712-line demo menu; replacing it with a
| hand-written Blade menu would put the same ability check in two places - the
| route and the link - and they drift. Here each item names the ability it
| needs, and Florex\Admin\Support\AdminNavigation is the only thing that reads
| it.
|
| `ability` is the enum's value, not the enum: this file is config, and
| `config:cache` serialises it. Enum *instances* survive that, but the constant
| expression is evaluated at load either way, so ->value keeps the cached file
| plain.
|
| `active` lists the route patterns that light the item up - a detail screen
| should keep its list item highlighted, so `admin.orders.*` rather than one
| route name.
|
| An item whose route is not registered yet is skipped rather than fatal, so
| this file can name a screen the week before it lands. AdminNavigationTest
| asserts every route named here exists, so the skip cannot hide a typo.
|
*/

return [

    [
        'label' => null,
        'items' => [
            [
                'label' => 'Dashboard',
                'route' => 'admin.dashboard',
                'ability' => AdminAbility::ViewOrders->value,
                'active' => ['admin.dashboard'],
            ],
        ],
    ],

    [
        'label' => 'Orders',
        'items' => [
            [
                // Rule 5. Paid customers are waiting in here, which is why it
                // is the only item in the panel that carries a badge.
                'label' => 'Confirmation queue',
                'route' => 'admin.orders.queue',
                'ability' => AdminAbility::ViewOrders->value,
                'badge' => 'orders.awaiting_confirmation',
                'active' => ['admin.orders.queue'],
            ],
            [
                'label' => 'All orders',
                'route' => 'admin.orders.index',
                'ability' => AdminAbility::ViewOrders->value,
                'active' => ['admin.orders.index', 'admin.orders.show'],
            ],
        ],
    ],

    [
        'label' => 'Catalogue',
        'items' => [
            [
                'label' => 'Products',
                'route' => 'admin.catalog.products.index',
                'ability' => AdminAbility::ManageCatalog->value,
                'active' => ['admin.catalog.products.*'],
            ],
            [
                'label' => 'Categories',
                'route' => 'admin.catalog.categories.index',
                'ability' => AdminAbility::ManageCatalog->value,
                'active' => ['admin.catalog.categories.*'],
            ],
            [
                'label' => 'Colours',
                'route' => 'admin.catalog.colours.index',
                'ability' => AdminAbility::ManageCatalog->value,
                'active' => ['admin.catalog.colours.*'],
            ],
            [
                'label' => 'Reviews',
                'route' => 'admin.reviews.queue',
                'ability' => AdminAbility::ModerateReviews->value,
                'badge' => 'reviews.pending',
                'active' => ['admin.reviews.*'],
            ],
        ],
    ],

    [
        'label' => 'Customers',
        'items' => [
            [
                'label' => 'Customers',
                'route' => 'admin.customers.index',
                'ability' => AdminAbility::ViewCustomers->value,
                'active' => ['admin.customers.index', 'admin.customers.show'],
            ],
            [
                'label' => 'Messages',
                'route' => 'admin.customers.messages.index',
                'ability' => AdminAbility::ViewCustomers->value,
                'badge' => 'enquiries.new',
                'active' => ['admin.customers.messages.*'],
            ],
        ],
    ],

    [
        'label' => 'Promotions',
        'items' => [
            [
                'label' => 'Coupons',
                'route' => 'admin.offers.coupons.index',
                'ability' => AdminAbility::ManageOffers->value,
                'active' => ['admin.offers.coupons.*'],
            ],
            [
                'label' => 'Offers',
                'route' => 'admin.offers.collections.index',
                'ability' => AdminAbility::ManageOffers->value,
                'active' => ['admin.offers.collections.*'],
            ],
        ],
    ],

    [
        'label' => 'Delivery',
        'items' => [
            [
                'label' => 'Calendar',
                'route' => 'admin.delivery.calendar',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.calendar'],
            ],
            [
                'label' => 'Blackout dates',
                'route' => 'admin.delivery.blackouts',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.blackouts*'],
            ],
            [
                'label' => 'PIN codes',
                'route' => 'admin.delivery.pincodes',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.pincodes'],
            ],
            [
                'label' => 'Slots',
                'route' => 'admin.delivery.slots',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.slots'],
            ],
        ],
    ],

    [
        'label' => 'Content',
        'items' => [
            [
                'label' => 'Homepage',
                'route' => 'admin.content.home.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.home.*'],
            ],
            [
                'label' => 'Menus',
                'route' => 'admin.content.menus.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.menus.*'],
            ],
            [
                'label' => 'Pages',
                'route' => 'admin.content.pages.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.pages.*'],
            ],
            [
                'label' => 'FAQs',
                'route' => 'admin.content.faqs.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.faqs.*'],
            ],
            [
                'label' => 'Banners',
                'route' => 'admin.content.banners.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.banners.*'],
            ],
            [
                'label' => 'Media library',
                'route' => 'admin.content.media.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.media.*'],
            ],
            [
                'label' => 'Settings',
                'route' => 'admin.content.settings.index',
                'ability' => AdminAbility::ManageSettings->value,
                'active' => ['admin.content.settings.*'],
            ],
        ],
    ],
];
