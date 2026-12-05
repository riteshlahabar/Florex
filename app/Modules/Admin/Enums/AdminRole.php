<?php

declare(strict_types=1);

namespace Florex\Admin\Enums;

/**
 * The four admin roles from docs/05-admin/screens.md.
 *
 * A fixed set in code rather than editable rows: FLOREX is a single-vendor shop
 * with a handful of staff, and these four were specified up front. If roles ever
 * need to be created by an admin at runtime, this is the seam to replace -
 * `abilities()` becomes a lookup, and nothing that gates on AdminAbility
 * changes.
 */
enum AdminRole: string
{
    case SuperAdmin = 'super_admin';
    case Manager = 'manager';
    case Operations = 'operations';
    case ContentEditor = 'content_editor';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Manager => 'Manager',
            self::Operations => 'Operations',
            self::ContentEditor => 'Content editor',
        };
    }

    /**
     * @return array<int, AdminAbility>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::SuperAdmin => AdminAbility::cases(),

            self::Manager => [
                AdminAbility::ViewOrders,
                AdminAbility::ConfirmOrders,
                AdminAbility::FulfilOrders,
                AdminAbility::ManageCatalog,
                AdminAbility::ModerateReviews,
                AdminAbility::ManageDelivery,
                AdminAbility::ManageOffers,
                AdminAbility::ManageContent,
                AdminAbility::ViewCustomers,
                AdminAbility::ManageCustomers,
            ],

            // Deliberately narrow: the confirmation queue, orders and the
            // delivery calendar. No catalogue, no pricing, no settings.
            self::Operations => [
                AdminAbility::ViewOrders,
                AdminAbility::ConfirmOrders,
                AdminAbility::FulfilOrders,
                AdminAbility::ManageDelivery,
            ],

            self::ContentEditor => [
                AdminAbility::ManageContent,
            ],
        };
    }

    public function can(AdminAbility $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }
}
