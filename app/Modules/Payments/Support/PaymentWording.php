<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

use Florex\Content\Repositories\SettingsRepository;

/**
 * Customer text that promises online payment, kept true while it is not open.
 *
 * Until Razorpay is set up no order can be paid, so the texts FLOREX shipped
 * with (the keys of CLOSED) are replaced by one that says so. Anything else
 * was written by the owner and is shown as is; nothing stored is changed.
 */
class PaymentWording
{
    public const string NOTICE_SETTING = 'checkout.prepaid_notice';

    private const string NOT_OPEN = 'No payment method is open at the moment. Please contact FLOREX.';

    /**
     * Shipped text => what it says while Razorpay is not set up.
     *
     * @var array<string, string>
     */
    private const array CLOSED = [
        'Online prepaid orders only. Cash on Delivery is not available.' => self::NOT_OPEN,
        'Secure prepaid checkout' => 'Secure checkout',
        'Online payment only' => 'Payment options coming soon',
        'Checkout accepts online prepaid payments - UPI, credit or debit card and net banking. Cash on Delivery is not offered.' => self::NOT_OPEN,
        'Choose a product, add it to your cart, enter your delivery details, select an available future delivery date and time slot, then continue to online prepaid payment.' => 'Choose a product, add it to your cart, enter your delivery details, then select an available future delivery date and time slot.',
    ];

    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * The payment notice beside the cart and checkout totals.
     */
    public function notice(): ?string
    {
        return $this->resolve($this->settings->get(self::NOTICE_SETTING));
    }

    public function resolve(?string $text): ?string
    {
        if ($text === null || RazorpayConfig::isConfigured()) {
            return $text;
        }

        return self::CLOSED[trim($text)] ?? $text;
    }
}
