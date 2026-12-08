<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Mail\RuntimeMailConfig;
use Florex\Admin\Enums\AdminRole;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\SettingSecret;
use Florex\Notifications\Database\Seeders\MailSettingsSeeder;
use Florex\Notifications\Mail\TemplatedMail;
use Illuminate\Support\Facades\Mail;

/**
 * The mailbox FLOREX sends from, set in the panel rather than in `.env`.
 *
 * Two things are worth proving beyond "the row saved": that the saved values
 * actually reach the mail transport - a setting nothing reads is worse than no
 * setting, because the screen says it is configured - and that the password
 * never comes back out, in the form, the table or an export.
 */
class MailSettingsTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MailSettingsSeeder::class);
    }

    public function test_the_seeded_install_sends_nowhere(): void
    {
        // `log` on install, deliberately: a placeholder SMTP host would fail
        // silently and look exactly like a broken sign-in.
        $this->assertSame('log', app(SettingsRepository::class)->get(RuntimeMailConfig::MAILER));
        $this->assertNull(app(SettingsRepository::class)->get(RuntimeMailConfig::HOST));
    }

    public function test_the_saved_credentials_reach_the_mail_transport(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->patch('/admin/content/settings/mail', [
                'settings' => [
                    'mail__mailer' => 'smtp',
                    'mail__host' => 'smtp.example.com',
                    'mail__port' => '465',
                    'mail__encryption' => 'ssl',
                    'mail__username' => 'florex@example.com',
                    'mail__password' => 'super-secret',
                    'mail__from_address' => 'orders@florex.example',
                    'mail__from_name' => 'FLOREX Nashik',
                ],
            ])
            ->assertRedirect();

        app(RuntimeMailConfig::class)->apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.com', config('mail.mailers.smtp.host'));
        // Cast, not left as the string the form posted.
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('florex@example.com', config('mail.mailers.smtp.username'));
        $this->assertSame('super-secret', config('mail.mailers.smtp.password'));
        $this->assertSame('orders@florex.example', config('mail.from.address'));
        $this->assertSame('FLOREX Nashik', config('mail.from.name'));
    }

    public function test_the_password_is_encrypted_in_the_row_and_never_rendered_back(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->patch('/admin/content/settings/mail', [
                'settings' => ['mail__password' => 'super-secret'],
            ])
            ->assertRedirect();

        $stored = (string) Setting::query()->where('key', RuntimeMailConfig::PASSWORD)->sole()->value;

        $this->assertNotSame('super-secret', $stored);
        $this->assertStringNotContainsString('super-secret', $stored);
        $this->assertSame('super-secret', SettingSecret::decrypt($stored));

        // The form shows that one is set, not what it is.
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->get('/admin/content/settings/mail')
            ->assertOk()
            ->assertDontSee('super-secret')
            ->assertSee('Leave blank to keep it.');
    }

    public function test_a_blank_password_field_keeps_the_stored_one(): void
    {
        $admin = $this->admin(AdminRole::SuperAdmin);

        $this->actingAs($admin, 'admin')->patch('/admin/content/settings/mail', [
            'settings' => ['mail__password' => 'super-secret'],
        ]);

        // Saving the group again without retyping the password - which is what
        // the form posts every time - must not wipe it.
        $this->actingAs($admin, 'admin')->patch('/admin/content/settings/mail', [
            'settings' => ['mail__host' => 'smtp.example.com', 'mail__password' => ''],
        ])->assertRedirect();

        $this->assertSame('super-secret', app(SettingsRepository::class)->secret(RuntimeMailConfig::PASSWORD));
    }

    public function test_an_unchanged_password_is_not_counted_as_a_change(): void
    {
        $admin = $this->admin(AdminRole::SuperAdmin);

        $this->actingAs($admin, 'admin')->patch('/admin/content/settings/mail', [
            'settings' => ['mail__password' => 'super-secret'],
        ]);

        // Re-typing the same password re-encrypts to different ciphertext, so
        // a naive comparison would report a change on every save.
        $this->actingAs($admin, 'admin')->patch('/admin/content/settings/mail', [
            'settings' => ['mail__password' => 'super-secret'],
        ])->assertRedirect();

        $this->followRedirects(
            $this->actingAs($admin, 'admin')->patch('/admin/content/settings/mail', [
                'settings' => ['mail__password' => 'super-secret'],
            ])
        )->assertSee('Nothing changed.');
    }

    public function test_the_mailer_and_encryption_only_accept_their_listed_values(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->patch('/admin/content/settings/mail', [
                'settings' => ['mail__mailer' => 'carrier-pigeon', 'mail__encryption' => 'rot13'],
            ])
            ->assertSessionHasErrors([
                'settings.mail__mailer' => 'Choose one of the listed options.',
                'settings.mail__encryption' => 'Choose one of the listed options.',
            ]);
    }

    public function test_the_port_and_from_address_are_checked_per_field(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->patch('/admin/content/settings/mail', [
                'settings' => ['mail__port' => '70000', 'mail__from_address' => 'not-an-address'],
            ])
            ->assertSessionHasErrors([
                'settings.mail__port' => 'This value is too long or too large.',
                'settings.mail__from_address' => 'Enter a valid email address.',
            ]);
    }

    public function test_the_test_email_goes_to_the_admin_who_asked(): void
    {
        Mail::fake();

        $admin = $this->admin(AdminRole::SuperAdmin);

        $this->actingAs($admin, 'admin')
            ->post('/admin/content/settings/test-mail')
            ->assertRedirect();

        Mail::assertSent(TemplatedMail::class, fn (TemplatedMail $mail): bool => $mail->hasTo($admin->email));
    }

    public function test_a_content_editor_cannot_touch_the_mail_credentials(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post('/admin/content/settings/test-mail')
            ->assertForbidden();

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->get('/admin/content/settings/mail')
            ->assertForbidden();
    }
}
