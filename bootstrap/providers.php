<?php

use App\Providers\AppServiceProvider;
use Florex\Admin\Providers\AdminServiceProvider;
use Florex\Cart\Providers\CartServiceProvider;
use Florex\Catalog\Providers\CatalogServiceProvider;
use Florex\Content\Providers\ContentServiceProvider;
use Florex\Customers\Providers\CustomersServiceProvider;
use Florex\Delivery\Providers\DeliveryServiceProvider;
use Florex\Notifications\Providers\NotificationsServiceProvider;
use Florex\Offers\Providers\OffersServiceProvider;
use Florex\Orders\Providers\OrdersServiceProvider;
use Florex\Payments\Providers\PaymentsServiceProvider;

return [
    AppServiceProvider::class,

    CustomersServiceProvider::class,
    CatalogServiceProvider::class,
    DeliveryServiceProvider::class,
    CartServiceProvider::class,
    OrdersServiceProvider::class,
    PaymentsServiceProvider::class,
    OffersServiceProvider::class,
    ContentServiceProvider::class,
    NotificationsServiceProvider::class,
    AdminServiceProvider::class,
];
