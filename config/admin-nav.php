<?php

declare(strict_types=1);

use Florex\Admin\Enums\AdminAbility;
use Florex\Content\Support\SettingsNavChildren;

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
                'icon' => 'home',
                'route' => 'admin.dashboard',
                'ability' => AdminAbility::ViewOrders->value,
                // Rule 5: new paid orders are started or cancelled on the
                // dashboard's New orders card, so their count sits on this
                // item.
                'badge' => 'orders.new',
                'active' => ['admin.dashboard'],
            ],
        ],
    ],

    [
        'label' => 'Orders',
        'items' => [
            [
                'label' => 'All orders',
                'icon' => 'ecommerce',
                'route' => 'admin.orders.index',
                'ability' => AdminAbility::ViewOrders->value,
                'active' => ['admin.orders.index', 'admin.orders.show'],
            ],
            [
                'label' => 'Payments',
                'icon' => 'bonus-kit',
                'route' => 'admin.payments.index',
                'ability' => AdminAbility::ViewPayments->value,
                'active' => ['admin.payments.*'],
            ],
        ],
    ],

    [
        'label' => 'Catalogue',
        'items' => [
            [
                'label' => 'Products',
                'icon' => 'package',
                'route' => 'admin.catalog.products.index',
                'ability' => AdminAbility::ManageCatalog->value,
                'active' => ['admin.catalog.products.*'],
            ],
            [
                'label' => 'Stock',
                'icon' => 'board',
                'route' => 'admin.catalog.stock.index',
                'ability' => AdminAbility::ManageStock->value,
                'active' => ['admin.catalog.stock.*'],
            ],
            [
                'label' => 'Categories',
                'icon' => 'layout',
                'route' => 'admin.catalog.categories.index',
                'ability' => AdminAbility::ManageCatalog->value,
                'active' => ['admin.catalog.categories.*'],
            ],
            [
                'label' => 'Colours',
                'icon' => 'ui-kits',
                'route' => 'admin.catalog.colours.index',
                'ability' => AdminAbility::ManageCatalog->value,
                'active' => ['admin.catalog.colours.*'],
            ],
            [
                'label' => 'Reviews',
                'icon' => 'bookmark',
                'route' => 'admin.reviews.queue',
                'ability' => AdminAbility::ModerateReviews->value,
                'badge' => 'reviews.pending',
                'active' => ['admin.reviews.*'],
            ],
            [
                'label' => 'Questions',
                'icon' => 'faq',
                'route' => 'admin.questions.index',
                'ability' => AdminAbility::AnswerQuestions->value,
                'badge' => 'questions.pending',
                'active' => ['admin.questions.*'],
            ],
            [
                'label' => 'Reported content',
                'icon' => 'task',
                'route' => 'admin.reported.index',
                'ability' => AdminAbility::ModerateReviews->value,
                'badge' => 'reported.open',
                'active' => ['admin.reported.*'],
            ],
        ],
    ],

    [
        'label' => 'Customers',
        'items' => [
            [
                'label' => 'Customers',
                'icon' => 'user',
                'route' => 'admin.customers.index',
                'ability' => AdminAbility::ViewCustomers->value,
                'active' => ['admin.customers.index', 'admin.customers.show'],
            ],
            [
                'label' => 'Messages',
                'icon' => 'email',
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
                'icon' => 'price',
                'route' => 'admin.offers.coupons.index',
                'ability' => AdminAbility::ManageOffers->value,
                'active' => ['admin.offers.coupons.*'],
            ],
            [
                'label' => 'Offers',
                'icon' => 'landing-page',
                'route' => 'admin.offers.collections.index',
                'ability' => AdminAbility::ManageOffers->value,
                'active' => ['admin.offers.collections.*'],
            ],
            [
                'label' => 'Campaigns',
                'icon' => 'email',
                'route' => 'admin.campaigns.index',
                'ability' => AdminAbility::ManageOffers->value,
                'active' => ['admin.campaigns.*'],
            ],
        ],
    ],

    [
        'label' => 'Delivery',
        'items' => [
            [
                'label' => 'Deliveries',
                'icon' => 'delivered',
                'route' => 'admin.delivery.deliveries',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.deliveries'],
            ],
            [
                'label' => 'Delivery staff',
                'icon' => 'contact',
                'route' => 'admin.delivery.staff',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.staff', 'admin.delivery.staff.*'],
            ],
            [
                'label' => 'Calendar',
                'icon' => 'calendar',
                'route' => 'admin.delivery.calendar',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.calendar'],
            ],
            [
                'label' => 'Closed days',
                'icon' => 'error',
                'route' => 'admin.delivery.blackouts',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.blackouts*'],
            ],
            [
                'label' => 'PIN codes',
                'icon' => 'maps',
                'route' => 'admin.delivery.pincodes',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.pincodes'],
            ],
            // SERVICE AREAS PAUSED (10-12-2026) - only the Nashik PIN list is served.
            // [
            //     'label' => 'Service areas',
            //     'icon' => 'maps',
            //     'route' => 'admin.delivery.areas',
            //     'ability' => AdminAbility::ManageDelivery->value,
            //     'active' => ['admin.delivery.areas'],
            // ],
            [
                'label' => 'Slots',
                'icon' => 'progress-delivery',
                'route' => 'admin.delivery.slots',
                'ability' => AdminAbility::ManageDelivery->value,
                'active' => ['admin.delivery.slots'],
            ],
        ],
    ],

    [
        'label' => 'Reports', // each with the ability of the screens its figures come from
        'items' => array_map(fn (array $report): array => [
            'label' => $report[0], 'icon' => 'reports',
            'route' => $report[1], 'active' => [$report[1]], 'ability' => $report[2]->value,
        ], [
            ['Sales report', 'admin.reports.sales', AdminAbility::ViewSales],
            ['Orders report', 'admin.reports.orders', AdminAbility::ViewOrders],
            ['Customers report', 'admin.reports.customers', AdminAbility::ViewCustomers],
            ['Products report', 'admin.reports.products', AdminAbility::ManageCatalog],
            ['Inventory report', 'admin.reports.inventory', AdminAbility::ManageStock],
            ['Payments report', 'admin.reports.payments', AdminAbility::ViewPayments],
            ['Coupons report', 'admin.reports.coupons', AdminAbility::ManageOffers],
            ['Delivery report', 'admin.reports.delivery', AdminAbility::ManageDelivery],
        ]),
    ],

    [
        'label' => 'Content',
        'items' => [
            [
                'label' => 'Homepage',
                'icon' => 'sample-page',
                'route' => 'admin.content.home.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.home.*'],
            ],
            [
                'label' => 'Menus',
                'icon' => 'sitemap',
                'route' => 'admin.content.menus.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.menus.*'],
            ],
            [
                'label' => 'Pages',
                'icon' => 'file',
                'route' => 'admin.content.pages.index',
                'ability' => AdminAbility::ManageContent->value,
                'active' => ['admin.content.pages.*'],
            ],
            [
                'label' => 'Settings',
                'icon' => 'widget',
                'route' => 'admin.content.settings.index',
                'ability' => AdminAbility::ManageSettings->value,
                'active' => ['admin.content.settings.*'],
                // A sub-menu with one item per settings group the admin can see.
                'children' => SettingsNavChildren::class,
            ],
        ],
    ],

    [
        'label' => 'System',
        'items' => [
            [
                'label' => 'Admin users',
                'icon' => 'authenticate',
                'route' => 'admin.system.users.index',
                'ability' => AdminAbility::ManageAdmins->value,
                'active' => ['admin.system.users.*'],
            ],
            [
                'label' => 'Change log',
                'icon' => 'reports',
                'route' => 'admin.system.changes',
                'ability' => AdminAbility::ViewAuditLog->value,
                'active' => ['admin.system.changes'],
            ],
        ],
    ],
];
