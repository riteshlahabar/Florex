<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Content\Database\Seeders\ContentFaqsSeeder;
use Florex\Content\Database\Seeders\ContentSettingsSeeder;
use Florex\Content\Models\Faq;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Support\Facades\Cache;

/**
 * What a customer reads about payment matches what checkout offers: the shipped
 * texts promise online payment, and say so only while it is open.
 */
class PaymentWordingTest extends CheckoutTestCase
{
    private const string NOTICE = 'Online prepaid orders only.';

    private const string FAQ = 'Checkout accepts online prepaid payments only - UPI, credit or debit card and net banking.';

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

    public function test_the_shipped_texts_never_mention_cash_on_delivery(): void
    {
        Setting::query()->delete();
        $this->seed([ContentSettingsSeeder::class, ContentFaqsSeeder::class]);

        $this->assertSame(self::NOTICE, Setting::query()->where('key', 'checkout.prepaid_notice')->value('value'));
        $this->assertSame(0, Setting::query()->where('value', 'like', '%cash%')->count());
        $this->assertSame(0, Faq::query()->where('answer', 'like', '%cash%')->orWhere('question', 'like', '%cash%')->count());
    }

    public function test_the_migration_rewords_only_the_shipped_texts(): void
    {
        $migration = require base_path('app/Modules/Content/Database/Migrations/2026_12_24_190000_drop_cash_on_delivery_from_payment_texts.php');
        $shipped = 'Checkout accepts online prepaid payments - UPI, credit or debit card and net banking. Cash on Delivery is not offered.';

        foreach (['Online prepaid orders only. Cash on Delivery is not available.', 'Pay online, or choose cash on delivery - cash orders are confirmed by FLOREX first.'] as $old) {
            $this->setSettings(['checkout.prepaid_notice' => $old]);
            Faq::query()->update(['answer' => $shipped]);
            Cache::flush();
            $this->get(route('faq'))->assertSee('Cash on Delivery'); // now cached

            $migration->up();

            $this->assertSame(self::NOTICE, app(SettingsRepository::class)->get('checkout.prepaid_notice'));
            $this->get(route('faq'))->assertSee(self::FAQ)->assertDontSee('Cash on Delivery');
        }

        $this->setSettings(['checkout.prepaid_notice' => 'Sorry, no cash on delivery here.']);
        Faq::query()->update(['answer' => $shipped.' Ask us.']);
        $migration->up();

        $this->assertSame('Sorry, no cash on delivery here.', app(SettingsRepository::class)->get('checkout.prepaid_notice'));
        $this->assertSame($shipped.' Ask us.', Faq::query()->sole()->answer);
    }

    public function test_the_owners_own_wording_is_shown_as_written(): void
    {
        $this->setRazorpay(false);
        $this->setSettings(['checkout.prepaid_notice' => 'Card or a smile. Ask us anything.']);
        $this->lineOn($this->cartFor($this->signIn()), 1, 79500);

        $this->get(route('cart'))->assertSee('Card or a smile. Ask us anything.');
    }
}
