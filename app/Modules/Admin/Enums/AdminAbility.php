<?php

declare(strict_types=1);

namespace Florex\Admin\Enums;

/**
 * What an admin may do, named once.
 *
 * Routes are gated on these rather than on roles, so adding a role never means
 * editing a route file, and "which role can confirm an order" is answered in
 * exactly one place (AdminRole::abilities()).
 */
enum AdminAbility: string
{
    // Orders - business rule 5 lives behind ConfirmOrders.
    case ViewOrders = 'orders.view';
    case ConfirmOrders = 'orders.confirm';
    case FulfilOrders = 'orders.fulfil';

    // What FLOREX took: the sales report, and the sales money on the dashboard
    // and in the other reports.
    case ViewSales = 'sales.view';
    case ViewPayments = 'payments.view';
    // Return a payment from its own page. Cancelling an order also refunds it,
    // and that stays with ConfirmOrders.
    case RefundPayments = 'payments.refund';
    case ManageCatalog = 'catalog.manage';
    case ManageStock = 'stock.manage';
    // Approve reviews, and handle what customers report.
    case ModerateReviews = 'catalog.reviews';
    // Answer, publish or turn down product questions.
    case AnswerQuestions = 'catalog.questions';
    case ManageDelivery = 'delivery.manage';
    case ManageOffers = 'offers.manage';
    case ManageContent = 'content.manage';
    case ViewCustomers = 'customers.view';
    // Approve, suspend or disable an account.
    case ManageCustomers = 'customers.manage';
    // Move a contact message along.
    case ManageEnquiries = 'enquiries.manage';
    case ManageSettings = 'settings.manage';
    case ManageAdmins = 'admins.manage';
    case ViewAuditLog = 'audit.view';
}
