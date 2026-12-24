<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Content\Models\Faq;
use Florex\Content\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * What a customer reads about payment matches what checkout offers: the shipped
 * texts promise online payment, and say so only while it is open.
 */
class PaymentWordingTest extends CheckoutTestCase
{
    private const string NOTICE = 'Online prepaid orders only. Cash on Delivery is not available.';

    private const string FAQ = 'Checkout accepts online prepaid payments - UPI, credit or debit card and net banking. Cash on Delivery is not offered.';

    protected function setUp(): void
    {
        parent::setUp();

        Faq::query()->create(['category' => 'Payment', 'question' => 'Which payment methods can I use?', 'answer' => self::FAQ, 'is_active' => true]);
        Cache::flush();
    }

    public function test_the_shipped_texts_say_when_payment_is_not_open(): void
    {
        $this->setSettings(['checkout.prepaid_notice' => self::NOTICE]);
        $this->lineOn($this->cartFor($this->signIn()), 1, 79500);
        $closed = 'No payment method is open at the moment. Please contact FLOREX.';

        foreach ([[true, self::NOTICE, self::FAQ], [false, $closed, $closed]] as [$open, $notice, $faq]) {
            $this->setRazorpay($open);

            foreach ([route('cart') => $notice, route('checkout') => $notice, route('faq') => $faq] as $url => $text) {
                $this->get($url)->assertOk()->assertSee($text);
            }

            $this->assertSame($notice, $this->getJson('/api/v1/content/settings')->json('data')['checkout.prepaid_notice']);
        }

        $this->assertSame(self::NOTICE, Setting::query()->where('key', 'checkout.prepaid_notice')->value('value'), 'Nothing stored may change.');
    }

    public function test_the_owners_own_wording_is_shown_as_written(): void
    {
        $this->setRazorpay(false);
        $this->setSettings(['checkout.prepaid_notice' => 'Card or a smile. Ask us anything.']);
        $this->lineOn($this->cartFor($this->signIn()), 1, 79500);

        $this->get(route('cart'))->assertSee('Card or a smile. Ask us anything.');
    }
}
