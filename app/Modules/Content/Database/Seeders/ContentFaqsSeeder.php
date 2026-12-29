<?php

declare(strict_types=1);

namespace Florex\Content\Database\Seeders;

use Florex\Content\Models\Faq;
use Illuminate\Database\Seeder;

/**
 * The prototype FAQ copy, grouped by category and ordered. The answers on
 * prices, accounts and confirmation follow decisions D20, D21 and D22.
 */
class ContentFaqsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->faqs() as $index => [$category, $question, $answer]) {
            Faq::query()->updateOrCreate(
                ['question' => $question],
                [
                    'category' => $category,
                    'answer' => $answer,
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function faqs(): array
    {
        return [
            [
                'Shopping & account',
                'Can I view product prices without signing in?',
                'No. Sign in with your mobile number first. Prices are shown once FLOREX has approved your account.',
            ],
            [
                'Shopping & account',
                'How do I create an account?',
                'Fill in your mobile number, name, email address and account type, then enter the one-time code we send you on WhatsApp. FLOREX has no passwords - your verified mobile number is your account. FLOREX then approves your account before you can see prices and order.',
            ],
            [
                'Shopping & account',
                'How do I place an order?',
                'Choose a product, add it to your cart, enter your delivery details, select an available future delivery date and time slot, then continue to online prepaid payment.',
            ],
            [
                'Delivery',
                'Does FLOREX offer instant or same-day delivery?',
                'No. FLOREX is designed for advance pre-booking and scheduled future delivery.',
            ],
            [
                'Delivery',
                'Where does FLOREX deliver?',
                'Delivery is limited to serviceable PIN codes configured by FLOREX for Nashik, Maharashtra. Enter your PIN code on the product page or at checkout to check availability.',
            ],
            [
                'Delivery',
                'Can I choose a delivery time slot?',
                'Yes. Each eligible date offers the available FLOREX time slots. A slot disappears once it is fully booked for that date.',
            ],
            [
                'Payment',
                'Which payment methods can I use?',
                'Checkout accepts online prepaid payments only - UPI, credit or debit card and net banking.',
            ],
            [
                'Payment',
                'Can I apply a coupon?',
                'Yes. Enter an eligible coupon code at checkout and the discount is calculated on your order subtotal.',
            ],
            [
                'Orders',
                'When is my order confirmed?',
                'Your order is confirmed as soon as your online payment is verified. You are told as soon as the order is confirmed.',
            ],
            [
                'Orders',
                'What happens if FLOREX cannot accept my order?',
                'If stock or your chosen date turns out to be unavailable, the order is rejected with a reason and the amount you paid is refunded.',
            ],
            [
                'Orders',
                'Can I change my delivery date after ordering?',
                'Delivery date changes depend on the order status. Contact FLOREX support and the team will help where the order has not yet been prepared.',
            ],
            [
                'Orders',
                'How can I track my order?',
                'Sign in and open My Account, then My Orders, to follow the status of each order and its delivery schedule.',
            ],
        ];
    }
}
