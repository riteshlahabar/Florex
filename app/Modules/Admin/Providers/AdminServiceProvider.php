<?php

declare(strict_types=1);

namespace Florex\Admin\Providers;

use App\Support\Modules\ModuleServiceProvider;

/**
 * The admin panel's own module: admin accounts, their roles, and the panel
 * chrome.
 *
 * It is a module rather than a slice of Customers because an admin is not a
 * customer - customers are phone-keyed and have no password at all (D4), while
 * an admin signs in with an email and a password. Sharing the `users` table
 * would mean reopening the password column that decision deliberately closed.
 *
 * The per-feature admin screens do NOT live here. An order screen belongs to
 * Orders, a product screen to Catalog - see docs/05-admin/screens.md, which
 * maps every screen to its module. This module owns only what is admin and
 * nothing else.
 */
class AdminServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Admin';
}
