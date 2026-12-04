<?php

declare(strict_types=1);

namespace Florex\Payments\Providers;

use App\Support\Modules\ModuleServiceProvider;

class PaymentsServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Payments';
}
