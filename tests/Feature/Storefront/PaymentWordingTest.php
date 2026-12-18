<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Faq;
use Florex\Content\Models\HomeSection;
use Florex\Content\Models\Setting;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What a customer reads about payment matches what checkout offers - also on a
 * database that still holds the texts from before cash on delivery existed.
 */
class PaymentWordingTest extends CheckoutTestCase
{
    private const string OLD_NOTICE = 'Online prepaid orders only. Cash on Delivery is not available.';

    private const string OLD_FAQ = 'Checkout accepts online prepaid payments - UPI, credit or debit card and net banking. Cash on Delivery is not offered.';

    protected function setUp(): void
    {
        parent::setUp();

        HomeSection::query()->create(['type' => HomeSectionType::UspBadges, 'title' => 'Why FLOREX', 'is_active' => true, 'sort_order' => 1,
            'config' => ['badges' => [['icon' => 'lock', 'label' => 'Secure prepaid checkout', 'text' => 'Online payment only']]]]);
        Faq::query()->create(['category' => 'Payment', 'question' => 'Which payment methods can I use?', 'answer' => self::OLD_FAQ, 'is_active' => true]);
        Cache::flush();
    }

    /**
     * @return array<string, array{0: bool, 1: bool, 2: string, 3: string, 4: string}>
     */
    public static function methods(): array
    {
        return [
            'online and cash' => [true, true, 'Pay online, or choose cash on delivery', 'Online payment or cash on delivery', 'and cash on delivery.'],
            'cash only' => [false, true, 'Pay by cash on delivery.', 'Cash on delivery', 'you pay when your order arrives'],
            'online only' => [true, false, self::OLD_NOTICE, 'Online payment only', 'Cash on Delivery is not offered.'],
        ];
    }

    #[DataProvider('methods')]
    public function test_the_old_stored_texts_follow_the_methods_on_offer(bool $online, bool $cash, string $notice, string $badge, string $faq): void
    {
        $this->offer($online, $cash, self::OLD_NOTICE);
        $customer = $this->signIn();
        $this->lineOn($this->cartFor($customer), 1, 79500);

        $pages = [route('cart') => $notice, route('checkout') => $notice, route('home') => $badge, route('faq') => $faq];

        foreach ($pages as $url => $text) {
            $response = $this->get($url)->assertOk()->assertSee($text);

            if ($cash) {
                $response->assertDontSee('Cash on Delivery is not')->assertDontSee('Online payment only')->assertDontSee('prepaid checkout');
            }
        }

        $this->assertStringContainsString($notice, $this->getJson('/api/v1/content/settings')->json('data')['checkout.prepaid_notice']);
        $this->assertSame(self::OLD_NOTICE, Setting::query()->where('key', 'checkout.prepaid_notice')->value('value'), 'Nothing stored may change.');
    }

    public function test_the_owners_own_wording_is_shown_as_written(): void
    {
        $this->offer(false, true, 'Cash, card or a smile. Ask us anything.');
        $this->lineOn($this->cartFor($this->signIn()), 1, 79500);

        $this->get(route('cart'))->assertSee('Cash, card or a smile. Ask us anything.');
    }

    private function offer(bool $online, bool $cash, string $notice): void
    {
        config(['services.razorpay.enabled' => true, 'services.razorpay.key_id' => $online ? 'rzp_test_fake' : null, 'services.razorpay.key_secret' => $online ? 'fake' : null]);
        $this->setSettings(['checkout.cod_enabled' => $cash ? '1' : '0', 'checkout.prepaid_notice' => $notice]);
    }
}
