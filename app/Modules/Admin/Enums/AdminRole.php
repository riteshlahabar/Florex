<?php

declare(strict_types=1);

namespace Florex\Admin\Enums;

/**
 * The admin roles from docs/05-admin/screens.md.
 *
 * A fixed set in code rather than editable rows: FLOREX is a single-vendor shop
 * with a handful of staff, and these were specified up front. If roles ever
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
    case CatalogueManager = 'catalogue_manager';
    case CustomerSupport = 'customer_support';
    case FinanceManager = 'finance_manager';
    case DeliveryManager = 'delivery_manager';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Manager => 'Manager',
            self::Operations => 'Operations',
            self::ContentEditor => 'Content editor',
            self::CatalogueManager => 'Catalogue manager',
            self::CustomerSupport => 'Customer support',
            self::FinanceManager => 'Finance manager',
            self::DeliveryManager => 'Delivery manager',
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
                AdminAbility::ViewSales,
                AdminAbility::ViewPayments,
                AdminAbility::RefundPayments,
                AdminAbility::ManageCatalog,
                AdminAbility::ManageStock,
                AdminAbility::ModerateReviews,
                AdminAbility::AnswerQuestions,
                AdminAbility::ManageDelivery,
                AdminAbility::ManageOffers,
                AdminAbility::ManageContent,
                AdminAbility::ViewCustomers,
                AdminAbility::ManageCustomers,
                AdminAbility::ManageEnquiries,
            ],

            // Deliberately narrow: new orders, orders, stock counts and the
            // delivery calendar. No product editing, no pricing, no settings.
            self::Operations => [
                AdminAbility::ViewOrders,
                AdminAbility::ConfirmOrders,
                AdminAbility::FulfilOrders,
                AdminAbility::ManageStock,
                AdminAbility::ManageDelivery,
            ],

            self::ContentEditor => [
                AdminAbility::ManageContent,
            ],

            // Categories, products, images, stock and prices.
            self::CatalogueManager => [
                AdminAbility::ManageCatalog,
                AdminAbility::ManageStock,
            ],

            // Customer enquiries and product questions, and orders to read. Never decides an account.
            self::CustomerSupport => [
                AdminAbility::ViewOrders,
                AdminAbility::AnswerQuestions,
                AdminAbility::ViewCustomers,
                AdminAbility::ManageEnquiries,
            ],

            // Reads orders; sees sales and payments, and refunds them.
            self::FinanceManager => [
                AdminAbility::ViewOrders,
                AdminAbility::ViewSales,
                AdminAbility::ViewPayments,
                AdminAbility::RefundPayments,
            ],

            // Schedules, delivery staff, assignments and failed deliveries. Does
            // not confirm, cancel or refund an order.
            self::DeliveryManager => [
                AdminAbility::ViewOrders,
                AdminAbility::FulfilOrders,
                AdminAbility::ManageDelivery,
            ],
        };
    }

    public function can(AdminAbility $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }

    /**
     * Whether this role may do everything the other may. Nobody gives, or acts
     * on, a role that can do something their own cannot.
     */
    public function covers(self $other): bool
    {
        foreach ($other->abilities() as $ability) {
            if (! $this->can($ability)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The roles this one may give to somebody.
     *
     * @return array<string, string> value => label
     */
    public function givable(): array
    {
        $roles = [];

        foreach (self::cases() as $role) {
            if ($this->covers($role)) {
                $roles[$role->value] = $role->label();
            }
        }

        return $roles;
    }
}
