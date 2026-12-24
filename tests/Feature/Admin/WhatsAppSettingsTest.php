<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Notifications\Contracts\WhatsAppSender;
use Florex\Notifications\Database\Seeders\WhatsAppSettingsSeeder;
use Florex\Notifications\Exceptions\WhatsAppFailedException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Settings > WhatsApp: the service's address and key, the QR code that connects
 * the number, and what is sent to the service itself.
 */
class WhatsAppSettingsTest extends AdminTestCase
{
    private const string URL = 'https://wa.florex.test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(WhatsAppSettingsSeeder::class);
        Http::preventStrayRequests();
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');
    }

    private function connectService(): void
    {
        $this->patch(route('admin.content.settings.update', 'whatsapp'), [
            'settings' => ['whatsapp__service_url' => self::URL, 'whatsapp__api_key' => 'a-secret-key'],
        ])->assertSessionHasNoErrors();
    }

    public function test_the_key_is_encrypted_and_never_shown_again(): void
    {
        $this->connectService();

        $this->assertDatabaseMissing('settings', ['value' => 'a-secret-key']);
        $this->get(route('admin.content.settings.edit', 'whatsapp'))
            ->assertOk()
            ->assertSee('WhatsApp connection')
            ->assertDontSee('a-secret-key');
    }

    public function test_the_card_asks_for_the_address_first(): void
    {
        $this->getJson(route('admin.content.settings.whatsapp.status'))
            ->assertOk()
            ->assertJson(['configured' => false, 'connected' => false]);
    }

    public function test_the_qr_code_is_shown_until_the_number_is_connected(): void
    {
        $this->connectService();
        Http::fake([
            self::URL.'/status' => Http::sequence()
                ->push(['success' => true, 'connected' => false])
                ->push(['success' => true, 'connected' => true, 'number' => '919876543210']),
            self::URL.'/qr' => Http::response(['success' => true, 'qrImageDataUrl' => 'data:image/png;base64,AAAA']),
        ]);

        $this->getJson(route('admin.content.settings.whatsapp.status'))
            ->assertJson(['connected' => false, 'qr' => 'data:image/png;base64,AAAA']);
        $this->getJson(route('admin.content.settings.whatsapp.status'))
            ->assertJson(['connected' => true, 'number' => '919876543210', 'qr' => null]);

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-api-key', 'a-secret-key'));
    }

    public function test_a_refused_key_is_said_plainly(): void
    {
        $this->connectService();
        Http::fake([self::URL.'/*' => Http::response(['success' => false, 'message' => 'Unauthorized'], 401)]);

        $this->getJson(route('admin.content.settings.whatsapp.status'))
            ->assertJson(['configured' => true, 'problem' => 'The WhatsApp service refused the API key.']);
    }

    public function test_a_message_goes_out_with_the_country_code(): void
    {
        $this->connectService();
        Http::fake([self::URL.'/send' => Http::response(['success' => true])]);

        app(WhatsAppSender::class)->send('9876543210', 'Hello');

        Http::assertSent(fn (Request $request): bool => $request['phone'] === '919876543210' && $request['message'] === 'Hello');
    }

    public function test_a_message_that_was_not_taken_is_a_failure(): void
    {
        $this->connectService();
        Http::fake([self::URL.'/send' => Http::response(['success' => false, 'message' => 'WhatsApp is not connected. Scan QR first.'], 409)]);

        $this->expectException(WhatsAppFailedException::class);

        app(WhatsAppSender::class)->send('9876543210', 'Hello');
    }

    public function test_the_number_can_be_disconnected(): void
    {
        $this->connectService();
        Http::fake([self::URL.'/logout' => Http::response(['success' => true])]);

        $this->post(route('admin.content.settings.whatsapp.disconnect'))->assertSessionHas('status');

        Http::assertSentCount(1);
    }

    public function test_only_a_super_admin_reaches_it(): void
    {
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');

        $this->getJson(route('admin.content.settings.whatsapp.status'))->assertForbidden();
        $this->post(route('admin.content.settings.whatsapp.disconnect'))->assertForbidden();
    }
}
