<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Content\Database\Seeders\ContentFaqsSeeder;
use Florex\Content\Models\Faq;
use Illuminate\Support\Facades\Cache;

/**
 * The FAQ answers on prices, accounts and confirmation say what FLOREX does
 * now (D20, D21, D22), on a new site and on one that holds the older answers.
 */
class FaqAnswersTest extends StorefrontTestCase
{
    private const string PRICES = 'Can I view product prices without signing in?';

    private const string ACCOUNT = 'How do I create an account?';

    private const string CONFIRMED = 'When is my order confirmed?';

    private const array ANSWERS = [
        self::PRICES => 'No. Sign in with your mobile number first. Prices are shown once FLOREX has approved your account.',
        self::ACCOUNT => 'Fill in your mobile number, name, email address and account type, then enter the one-time code we send you on WhatsApp. FLOREX has no passwords - your verified mobile number is your account. FLOREX then approves your account before you can see prices and order.',
        self::CONFIRMED => 'Your order is confirmed as soon as your online payment is verified. You are told as soon as the order is confirmed.',
    ];

    /** Every answer FLOREX has shipped before. */
    private const array SHIPPED = [
        [self::PRICES, 'Yes. Product prices are visible to everyone, including visitors who are not signed in.'],
        [self::ACCOUNT, 'Enter your mobile number and verify the one-time password sent to it. FLOREX has no passwords - your verified phone number is your account.'],
        [self::ACCOUNT, 'Enter your email address and verify the one-time code we email to it. FLOREX has no passwords - your verified email address is your account.'],
        [self::CONFIRMED, 'Payment places your order with FLOREX, and our team then confirms final stock and date availability before accepting it. You are told as soon as the order is confirmed.'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ContentFaqsSeeder::class);
        Cache::flush();
    }

    public function test_a_new_site_is_seeded_with_the_new_answers(): void
    {
        foreach (self::ANSWERS as $question => $answer) {
            $this->assertSame($answer, $this->answerTo($question));
            $this->get(route('faq'))->assertOk()->assertSee($question)->assertSee($answer);
        }
    }

    public function test_the_migration_replaces_every_shipped_answer(): void
    {
        foreach (self::SHIPPED as [$question, $shipped]) {
            $others = $this->answersExcept($question);
            $this->store($question, $shipped);
            Cache::flush();
            $this->get(route('faq'))->assertSee($shipped); // now cached

            $this->migrateAnswers();

            $this->assertSame(self::ANSWERS[$question], $this->answerTo($question));
            $this->get(route('faq'))->assertSee(self::ANSWERS[$question])->assertDontSee($shipped);
            $this->assertSame($others, $this->answersExcept($question), 'No other answer may change.');
        }
    }

    public function test_the_migration_leaves_the_owners_own_answers_alone(): void
    {
        foreach (self::SHIPPED as [$question, $shipped]) {
            $this->store($question, $shipped.' Ask us.');

            $this->migrateAnswers();

            $this->assertSame($shipped.' Ask us.', $this->answerTo($question));
        }
    }

    private function migrateAnswers(): void
    {
        (require base_path('app/Modules/Content/Database/Migrations/2026_12_29_160000_update_account_and_confirmation_faq_answers.php'))->up();
    }

    private function store(string $question, string $answer): void
    {
        Faq::query()->where('question', $question)->update(['answer' => $answer]);
    }

    private function answerTo(string $question): string
    {
        return Faq::query()->where('question', $question)->sole()->answer;
    }

    /**
     * @return array<string, string>
     */
    private function answersExcept(string $question): array
    {
        return Faq::query()->where('question', '!=', $question)->orderBy('id')->pluck('answer', 'question')->all();
    }
}
