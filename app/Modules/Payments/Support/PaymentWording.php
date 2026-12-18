<?php

declare(strict_types=1);

namespace Florex\Payments\Support;

use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Actions\PlaceOrderAction;

/**
 * Customer text that names the payment methods, kept true to the ones on offer.
 *
 * The texts FLOREX shipped with (STANDARD) are still in the database of every
 * shop that never edited them, and say "no cash on delivery" beside a working
 * cash option. Such a text is read as "the standard wording" and worded for
 * today's methods. Anything else was written by the owner and is shown as is;
 * nothing stored is changed.
 */
class PaymentWording
{
    public const string NOTICE_SETTING = 'checkout.prepaid_notice';

    private const string ONLINE = 'online';

    private const string CASH = 'cash';

    private const string BOTH = 'both';

    private const string NONE = 'none';

    /**
     * Shipped text => what it says now, per methods on offer.
     *
     * @var array<string, array<string, string>>
     */
    private const array STANDARD = [
        'Online prepaid orders only. Cash on Delivery is not available.' => self::NOTICE,
        'Pay online, or choose cash on delivery - cash orders are confirmed by FLOREX first.' => self::NOTICE,
        'Secure prepaid checkout' => [
            self::ONLINE => 'Secure prepaid checkout',
            self::CASH => 'Secure checkout',
            self::BOTH => 'Secure checkout',
            self::NONE => 'Secure checkout',
        ],
        'Online payment only' => [
            self::ONLINE => 'Online payment only',
            self::CASH => 'Cash on delivery',
            self::BOTH => 'Online payment or cash on delivery',
            self::NONE => 'Payment options coming soon',
        ],
        'Checkout accepts online prepaid payments - UPI, credit or debit card and net banking. Cash on Delivery is not offered.' => [
            self::ONLINE => 'Checkout accepts online prepaid payments - UPI, credit or debit card and net banking. Cash on Delivery is not offered.',
            self::CASH => 'Checkout accepts cash on delivery: you pay when your order arrives. Online payment is not offered at the moment.',
            self::BOTH => 'Checkout accepts online payments - UPI, credit or debit card and net banking - and cash on delivery.',
            self::NONE => 'No payment method is open at the moment. Please contact FLOREX.',
        ],
        'Choose a product, add it to your cart, enter your delivery details, select an available future delivery date and time slot, then continue to online prepaid payment.' => [
            self::ONLINE => 'Choose a product, add it to your cart, enter your delivery details, select an available future delivery date and time slot, then continue to online prepaid payment.',
            self::CASH => 'Choose a product, add it to your cart, enter your delivery details, select an available future delivery date and time slot, then place your order with cash on delivery.',
            self::BOTH => 'Choose a product, add it to your cart, enter your delivery details, select an available future delivery date and time slot, then pay online or choose cash on delivery.',
            self::NONE => 'Choose a product, add it to your cart, enter your delivery details, then select an available future delivery date and time slot.',
        ],
    ];

    /** @var array<string, string> */
    private const array NOTICE = [
        self::ONLINE => 'Online prepaid orders only. Cash on Delivery is not available.',
        self::CASH => 'Pay by cash on delivery. Cash orders are confirmed by FLOREX first.',
        self::BOTH => 'Pay online, or choose cash on delivery - cash orders are confirmed by FLOREX first.',
        self::NONE => 'No payment method is open at the moment. Please contact FLOREX.',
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
        return $text === null ? null : self::STANDARD[trim($text)][$this->offered()] ?? $text;
    }

    /**
     * The badges of a homepage section, worded the same way.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function resolveBadges(array $config): array
    {
        foreach ((array) ($config['badges'] ?? []) as $index => $badge) {
            foreach (['label', 'text'] as $part) {
                if (is_string($badge[$part] ?? null)) {
                    $config['badges'][$index][$part] = $this->resolve($badge[$part]);
                }
            }
        }

        return $config;
    }

    private function offered(): string
    {
        $online = RazorpayConfig::isConfigured();
        $cash = $this->settings->boolean(PlaceOrderAction::COD_SETTING, true);

        return match (true) {
            $online && $cash => self::BOTH,
            $online => self::ONLINE,
            $cash => self::CASH,
            default => self::NONE,
        };
    }
}
