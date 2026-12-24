<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use App\Support\Dates;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderAwaitsPayment;
use Florex\Orders\Support\PaymentWindow;
use Florex\Payments\Contracts\PaymentGateway;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Support\RazorpayConfig;

/**
 * What a client needs to open Razorpay for an order, the same for the app and
 * the website. The contract is in docs/03-api/endpoints.md; the key id is the
 * only credential in it.
 */
class DescribeOrderPaymentAction
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly PaymentWindow $window,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @return array{required: bool, test_mode: bool, gateway: string, key_id: string|null, razorpay_order_id: string|null, amount_paise: int, currency: string, order_number: string, name: string, prefill: array{name: string, email: string, contact: string}, expires_at: string|null}
     */
    public function handle(Order $order): array
    {
        $required = OrderAwaitsPayment::check($order);
        $payable = $required && RazorpayConfig::takesRealPayments();
        $customer = $order->user;
        $phone = (string) ($customer?->phone ?: $order->recipient_phone);

        return [
            'required' => $required,
            'test_mode' => $required ? RazorpayConfig::isBypassed() : $this->hasTestPayment($order),
            'gateway' => 'razorpay',
            'key_id' => $payable ? RazorpayConfig::keyId() : null,
            'razorpay_order_id' => $payable ? $this->payments->findOpenForOrder($order->id)?->razorpay_order_id : null,
            'amount_paise' => $order->total_paise->paise,
            'currency' => PaymentGateway::CURRENCY,
            'order_number' => $order->order_number,
            'name' => $this->settings->get('brand.name') ?: 'FLOREX',
            'prefill' => [
                'name' => (string) ($customer?->name ?: $order->recipient_name),
                'email' => (string) $customer?->email,
                'contact' => '+91'.substr($phone, -10),
            ],
            'expires_at' => $required ? Dates::ist($this->window->closesAt($order))?->toAtomString() : null,
        ];
    }

    /** Whether the order was paid without any money (D23). */
    public function hasTestPayment(Order $order): bool
    {
        return $this->payments->findVerifiedForOrder($order->id)?->isTest() ?? false;
    }
}
