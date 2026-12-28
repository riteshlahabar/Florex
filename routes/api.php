<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| The `api/v1` prefix is applied in bootstrap/app.php, so the paths declared
| below carry no version of their own. The Flutter app ships to stores and old
| builds keep calling the contract they were compiled against - a breaking
| change means v2 beside this file, never an edit in place.
|
| The surface is split by module so no one file grows past reading length. The
| complete list of endpoints lives in docs/03-api/endpoints.md.
|
*/

require __DIR__.'/api/v1/addresses.php';
require __DIR__.'/api/v1/auth.php';
require __DIR__.'/api/v1/cart.php';
require __DIR__.'/api/v1/catalog.php';
require __DIR__.'/api/v1/content.php';
require __DIR__.'/api/v1/delivery.php';
require __DIR__.'/api/v1/devices.php';
require __DIR__.'/api/v1/notifications.php';
require __DIR__.'/api/v1/orders.php';
require __DIR__.'/api/v1/payments.php';
require __DIR__.'/api/v1/questions.php';
