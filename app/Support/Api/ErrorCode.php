<?php

declare(strict_types=1);

namespace App\Support\Api;

/**
 * Every stable error code the API can return.
 *
 * The Flutter client and the Blade storefront switch on these strings, never on
 * the message - messages are admin-editable and translatable. A code is never
 * renamed or reused once shipped; a new failure gets a new code.
 *
 * Domain codes are declared by the exception that throws them
 * (see App\Support\Exceptions\DomainRuleException) and mirrored here so the
 * whole surface is readable in one place and referenced without typing literals.
 */
final class ErrorCode
{
    // Transport and framework failures.
    public const string UNAUTHENTICATED = 'UNAUTHENTICATED';

    public const string TOKEN_EXPIRED = 'TOKEN_EXPIRED';

    public const string FORBIDDEN = 'FORBIDDEN';

    public const string NOT_FOUND = 'NOT_FOUND';

    public const string METHOD_NOT_ALLOWED = 'METHOD_NOT_ALLOWED';

    public const string VALIDATION_FAILED = 'VALIDATION_FAILED';

    public const string RATE_LIMITED = 'RATE_LIMITED';

    public const string SERVER_ERROR = 'SERVER_ERROR';

    public const string SERVICE_UNAVAILABLE = 'SERVICE_UNAVAILABLE';

    // Auth path (see docs/03-api/authentication.md). FLOREX sends the code
    // itself, so these are its own failures and not a provider's.
    public const string OTP_INVALID = 'OTP_INVALID';

    public const string OTP_EXPIRED = 'OTP_EXPIRED';

    public const string OTP_ATTEMPTS_EXCEEDED = 'OTP_ATTEMPTS_EXCEEDED';

    public const string OTP_THROTTLED = 'OTP_THROTTLED';

    public const string OTP_SEND_FAILED = 'OTP_SEND_FAILED';

    public const string CUSTOMER_DISABLED = 'CUSTOMER_DISABLED';

    // Login (not sign-up) with a verified code for a number that has no
    // account. The code stays live, so the client asks for the sign-up details.
    public const string ACCOUNT_NOT_FOUND = 'ACCOUNT_NOT_FOUND';

    // Sign-up with an email that is on another account. The code stays live.
    public const string EMAIL_IN_USE = 'EMAIL_IN_USE';

    // The account cannot be deleted while an order or a refund is open.
    public const string ACCOUNT_HAS_OPEN_ORDERS = 'ACCOUNT_HAS_OPEN_ORDERS';

    // Prices, the cart and ordering need a customer FLOREX has approved.
    public const string APPROVAL_REQUIRED = 'APPROVAL_REQUIRED';

    // Delivery - business rules 1, 2 and 4.
    public const string PIN_NOT_SERVICEABLE = 'PIN_NOT_SERVICEABLE';

    public const string DATE_NOT_ELIGIBLE = 'DATE_NOT_ELIGIBLE';

    public const string SLOT_UNAVAILABLE = 'SLOT_UNAVAILABLE';

    // Cart and offers.
    public const string CART_EMPTY = 'CART_EMPTY';

    public const string VARIANT_UNAVAILABLE = 'VARIANT_UNAVAILABLE';

    // Under the product's minimum quantity, or between two steps.
    public const string QUANTITY_NOT_ALLOWED = 'QUANTITY_NOT_ALLOWED';

    public const string COUPON_INVALID = 'COUPON_INVALID';

    /**
     * The cart was re-priced and the total moved between quote and pay. The
     * client must show the new total and ask for fresh confirmation, so this is
     * a 409 rather than a 422.
     */
    public const string PRICE_CHANGED = 'PRICE_CHANGED';

    // Reviews. Submission lands pending for moderation, so these are the only
    // two ways it can be refused.
    public const string REVIEW_ALREADY_SUBMITTED = 'REVIEW_ALREADY_SUBMITTED';

    public const string INVALID_REVIEW_RATING = 'INVALID_REVIEW_RATING';

    // A review, question or answer this customer has already reported.
    public const string ALREADY_REPORTED = 'ALREADY_REPORTED';

    // Content. The offered contact topics are an admin-editable setting, so an
    // off-list topic is refused rather than stored.
    public const string INVALID_CONTACT_TOPIC = 'INVALID_CONTACT_TOPIC';

    // Orders and payments - business rules 3 and 5.
    public const string ILLEGAL_STATUS_TRANSITION = 'ILLEGAL_STATUS_TRANSITION';

    public const string ORDER_NOT_CANCELLABLE = 'ORDER_NOT_CANCELLABLE';

    // Pay now refused, and why.
    public const string ORDER_ALREADY_PAID = 'ORDER_ALREADY_PAID';

    public const string ORDER_EXPIRED = 'ORDER_EXPIRED';

    public const string ORDER_CANCELLED = 'ORDER_CANCELLED';

    public const string ORDER_NOT_PAYABLE = 'ORDER_NOT_PAYABLE';

    public const string PAYMENT_VERIFICATION_FAILED = 'PAYMENT_VERIFICATION_FAILED';

    // Genuine, but not captured yet or not checkable now: wait, never pay again.
    public const string PAYMENT_PENDING = 'PAYMENT_PENDING';

    public const string WEBHOOK_SIGNATURE_INVALID = 'WEBHOOK_SIGNATURE_INVALID';

    // App meta.
    public const string APP_UPDATE_REQUIRED = 'APP_UPDATE_REQUIRED';

    /**
     * Codes that mean "the state moved under you, confirm again" and so answer
     * 409 instead of the default 422 for a refused business rule.
     *
     * @var list<string>
     */
    public const array CONFLICT_CODES = [
        self::PRICE_CHANGED,
    ];

    /**
     * Codes that mean "this account may not do that", answered 403.
     *
     * @var list<string>
     */
    public const array FORBIDDEN_CODES = [
        self::APPROVAL_REQUIRED,
    ];

    /**
     * Not a customer's mistake but a request that is not what it claims to be,
     * answered 400.
     *
     * @var list<string>
     */
    public const array BAD_REQUEST_CODES = [
        self::WEBHOOK_SIGNATURE_INVALID,
    ];

    private function __construct() {}
}
