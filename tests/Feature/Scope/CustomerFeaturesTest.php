<?php

declare(strict_types=1);

namespace Tests\Feature\Scope;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductQuestion;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\User;
use Florex\Notifications\Database\Seeders\NotificationTemplateSeeder;
use Florex\Notifications\Models\Campaign;
use Florex\Notifications\Models\NotificationLog;
use Florex\Notifications\Models\NotificationPreference;
use Florex\Notifications\Support\UnsubscribeLink;
use Florex\Orders\Models\Order;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminTestCase;
use Tests\Support\InteractsWithWhatsAppOtp;

/**
 * Points 22 to 27 from the customer's side: questions and reports, offers by
 * consent, search engines, app links and deleting an account.
 */
class CustomerFeaturesTest extends AdminTestCase
{
    use InteractsWithWhatsAppOtp;

    public function test_a_question_is_public_only_after_staff_publish_it(): void
    {
        $product = $this->shopProduct();
        $page = '/product/'.$product->slug;
        $this->get(route('product.question', $product->slug))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->post(route('product.question.store', $product->slug), ['question' => '<script>x()</script> How long do they last?'])
            ->assertSessionHasNoErrors();
        $question = ProductQuestion::query()->sole();
        $this->get($page)->assertOk()->assertDontSee('How long do they last?');
        $this->assertSame(0, $this->getJson("/api/v1/products/{$product->slug}/questions")->json('meta.total'));

        $this->actingAs($this->admin(AdminRole::CustomerSupport), 'admin');
        $this->patch(route('admin.questions.answer', $question), ['answer' => 'About a week.', 'publish' => '1'])->assertSessionHasNoErrors();
        $this->get($page)->assertOk()->assertSee('How long do they last?')->assertSee('About a week.')->assertDontSee('<script>x()', false);
        $this->getJson("/api/v1/products/{$product->slug}/questions")->assertOk()->assertJsonCount(1, 'data');
        $this->get(route('admin.reported.index'))->assertForbidden();
    }

    public function test_a_question_is_reported_once_and_never_by_its_writer(): void
    {
        $product = $this->shopProduct();
        $writer = User::factory()->create();
        $question = $this->publishedQuestion($product, $writer);
        $url = route('product.report.store', [$product->slug, 'question', $question->id]);
        $other = $this->shopProduct();

        $this->actingAs($writer)->post($url, ['reason' => 'spam'])->assertNotFound();
        $this->actingAs(User::factory()->create())->post($url, ['reason' => 'nonsense'])->assertSessionHasErrors('reason');
        $this->post($url, ['reason' => 'spam'])->assertSessionHasNoErrors();
        $this->post($url, ['reason' => 'spam']);
        $this->travel(2)->minutes();
        $this->post(route('product.report.store', [$other->slug, 'question', $question->id]), ['reason' => 'spam'])->assertNotFound();
        $this->assertDatabaseCount('content_reports', 1);
    }

    public function test_a_campaign_reaches_only_those_who_said_yes_and_only_once(): void
    {
        $this->seed(NotificationTemplateSeeder::class);
        Mail::fake();
        $yes = User::factory()->create(['email' => 'yes@example.com']);
        $no = User::factory()->create(['email' => 'no@example.com']);
        $waiting = User::factory()->approval(ApprovalStatus::Pending)->create(['email' => 'waiting@example.com']);
        $disabled = User::factory()->disabled()->create(['email' => 'disabled@example.com']);
        foreach ([$yes, $waiting, $disabled] as $user) {
            NotificationPreference::query()->create(['user_id' => $user->id, 'promotional_email' => true, 'promotional_push' => false]);
        }
        $this->actingAs($this->admin(), 'admin');

        $this->post(route('admin.campaigns.store'), ['title' => 'Diwali', 'message' => '<script>x()</script> Offers', 'channels' => ['mail']])->assertSessionHasNoErrors();
        $campaign = Campaign::query()->sole();
        $this->post(route('admin.campaigns.send', $campaign))->assertSessionHasNoErrors();
        $this->post(route('admin.campaigns.send', $campaign))->assertSessionHasErrors('campaign');
        $this->delete(route('admin.campaigns.destroy', $campaign))->assertSessionHasErrors();

        $this->assertSame([$yes->id], NotificationLog::query()->where('event', 'offer.campaign')->pluck('notifiable_id')->all());
        $this->get(route('admin.campaigns.show', $campaign))->assertOk()->assertDontSee('<script>x()', false);
        $this->assertNotContains($no->id, NotificationLog::query()->pluck('notifiable_id')->all());
    }

    public function test_unsubscribing_needs_the_signed_link_and_the_button(): void
    {
        $user = User::factory()->create();
        NotificationPreference::query()->create(['user_id' => $user->id, 'promotional_email' => true, 'promotional_push' => true]);
        $link = UnsubscribeLink::for($user->id);
        $wants = fn (): bool => (bool) NotificationPreference::query()->where('user_id', $user->id)->value('promotional_email');

        $this->get($link)->assertOk()->assertSee('Stop offer emails?')->assertSee('noindex', false);
        $this->assertTrue($wants());
        $this->get(str_replace('/unsubscribe/'.$user->id, '/unsubscribe/'.($user->id + 1), $link))->assertForbidden();
        $this->post(route('marketing.unsubscribe.store', $user->id))->assertForbidden();
        $this->post($link)->assertOk()->assertSee('You are unsubscribed');
        $this->assertFalse($wants());
    }

    public function test_search_engines_get_no_price_and_no_hidden_product(): void
    {
        $shown = $this->shopProduct(price: 123400);
        $hidden = $this->shopProduct();
        $hidden->update(['is_active' => false]);

        $this->get('/robots.txt')->assertOk()->assertSee('/sitemap.xml');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/product/'.$shown->slug)->assertDontSee('/product/'.$hidden->slug.'<', false);

        foreach ([null, User::factory()->approval(ApprovalStatus::Pending)->create()] as $visitor) {
            $visitor === null ?: $this->actingAs($visitor);
            foreach (['/product/'.$shown->slug, '/shop', '/search?q=rose', '/shop?min_price=1200'] as $path) {
                $html = (string) $this->get($path)->assertOk()->getContent();
                $this->assertDoesNotMatchRegularExpression('/1,234|123400|1234\.00/', $html, $path);
            }
            $this->get('/product/'.$shown->slug)->assertSee('rel="canonical"', false)->assertSee('application/ld+json', false);
        }

        $this->actingAs(User::factory()->create())->get('/product/'.$shown->slug)->assertSee('1,234');
        $this->get('/account')->assertSee('noindex', false);
    }

    public function test_the_price_filter_works_only_for_an_approved_customer(): void
    {
        $cheap = $this->shopProduct(price: 10000);
        $dear = $this->shopProduct(price: 900000);
        $slugs = fn (): array => array_column($this->getJson('/api/v1/products?min_paise=500000')->json('data'), 'slug');

        $this->assertEqualsCanonicalizing([$cheap->slug, $dear->slug], $slugs());
        $this->actingAs(User::factory()->create(), 'sanctum');
        $this->assertSame([$dear->slug], $slugs());
    }

    public function test_the_app_link_files_exist_only_once_they_are_set(): void
    {
        $this->get('/.well-known/assetlinks.json')->assertNotFound();
        $this->get('/.well-known/apple-app-site-association')->assertNotFound();
        config(['api.links.android_sha256' => 'AA:BB', 'api.links.apple_team_id' => 'TEAM1']);
        $this->getJson('/.well-known/assetlinks.json')->assertOk()->assertJsonPath('0.target.sha256_cert_fingerprints.0', 'AA:BB');
        $this->getJson('/.well-known/apple-app-site-association')->assertOk()->assertJsonMissing(['/' => '/checkout']);
    }

    public function test_an_account_is_deleted_with_a_code_and_keeps_its_orders(): void
    {
        $this->fakeWhatsApp();
        $this->seed(NotificationTemplateSeeder::class);
        $user = User::factory()->create(['name' => 'Asha Kulkarni', 'phone' => '9876543210']);
        $order = Order::factory()->delivered()->create(['user_id' => $user->id]);
        $token = $user->createToken('phone')->plainTextToken;

        $this->get('/delete-account')->assertOk();
        $this->get(route('delete-account.start'))->assertRedirect(route('login'));
        $this->actingAs($user)->post(route('delete-account.code'))->assertSessionHasNoErrors();
        $code = $this->whatsAppOtpCode('9876543210');

        $this->post(route('delete-account.destroy'), ['code' => $code === '111111' ? '222222' : '111111'])->assertSessionHasErrors('code');
        $this->post(route('delete-account.destroy'), ['code' => $code])->assertSessionHasNoErrors()->assertRedirect(route('home'));

        $this->assertGuest('web');
        $this->assertDatabaseMissing('users', ['phone' => '9876543210']);
        $this->assertDatabaseMissing('users', ['name' => 'Asha Kulkarni']);
        $this->assertModelExists($order);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->actingAs($this->admin(), 'admin')->get(route('admin.orders.show', $order->order_number))->assertOk();
    }

    public function test_an_account_with_an_order_under_way_is_not_deleted(): void
    {
        $this->fakeWhatsApp();
        $this->seed(NotificationTemplateSeeder::class);
        $user = User::factory()->create();
        Order::factory()->confirmed()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('delete-account.code'))->assertSessionHasErrors('code');
        $this->assertNotNull($user->fresh()?->phone);
    }

    private function shopProduct(int $price = 50000): Product
    {
        $product = Product::factory()->create(['is_active' => true]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'price_paise' => $price, 'mrp_paise' => $price]);

        return $product;
    }

    private function publishedQuestion(Product $product, User $writer): ProductQuestion
    {
        $question = ProductQuestion::query()->create(['product_id' => $product->id, 'user_id' => $writer->id, 'body' => 'Fresh every day?']);
        $question->forceFill(['status' => 'approved', 'approved_at' => now()])->save();

        return $question;
    }
}
