<?php

declare(strict_types=1);

namespace App\Support\Mail;

use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Database\QueryException;
use Illuminate\Mail\MailManager;

/**
 * Pushes the admin's mail credentials into the mail config before a send.
 *
 * The owner sets the mailbox in the panel, not in `.env`: a shared hosting
 * handover should not need a file edit and a deploy to change who the sign-in
 * codes come from. See the mail group in Settings.
 *
 * `.env` stays the fallback. Any key left blank in the panel is simply not
 * overridden, so a fresh install still works from its env values and a
 * half-filled form cannot leave the shop with no mailer at all.
 *
 * Called at the point of sending rather than from a ServiceProvider's boot:
 * the overwhelming majority of requests send no email, and booting a config
 * override on all of them would read settings for nothing.
 */
final class RuntimeMailConfig
{
    public const string GROUP = 'mail';

    public const string MAILER = 'mail.mailer';

    public const string HOST = 'mail.host';

    public const string PORT = 'mail.port';

    public const string ENCRYPTION = 'mail.encryption';

    public const string USERNAME = 'mail.username';

    public const string PASSWORD = 'mail.password';

    public const string FROM_ADDRESS = 'mail.from_address';

    public const string FROM_NAME = 'mail.from_name';

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly Config $config,
        private readonly MailFactory $mail,
    ) {}

    public function apply(): void
    {
        try {
            $mailer = $this->settings->get(self::MAILER);
        } catch (QueryException) {
            // Install time: the settings table is not there yet. Env stands.
            return;
        }

        if ($mailer !== null && $mailer !== '') {
            $this->config->set('mail.default', $mailer);
        }

        $this->applySmtp();
        $this->applyFrom();

        /*
         | The manager memoises a built mailer per name, and that instance
         | holds the transport it was built with - so without this the first
         | mail of the request would keep using the config this method just
         | replaced.
         |
         | Guarded by the type because the binding is the Factory contract, not
         | the manager: under Mail::fake() it is a MailFake with nothing to
         | forget, and a hard call would fail every test that sends mail.
         */
        if ($this->mail instanceof MailManager) {
            $this->mail->forgetMailers();
        }
    }

    private function applySmtp(): void
    {
        $this->set('mail.mailers.smtp.host', $this->settings->get(self::HOST));
        $this->setPort($this->settings->get(self::PORT));
        $this->set('mail.mailers.smtp.username', $this->settings->get(self::USERNAME));
        $this->set('mail.mailers.smtp.password', $this->settings->secret(self::PASSWORD));

        /*
         | Symfony's transport is chosen by scheme, not by an "encryption" name:
         | `smtps` is implicit TLS on 465, `smtp` is a plain connection that
         | upgrades with STARTTLS when the server offers it. The admin still
         | picks TLS/SSL/None, because that is what every mail provider's setup
         | page calls it.
         */
        $encryption = $this->settings->get(self::ENCRYPTION);

        if ($encryption !== null && $encryption !== '') {
            $this->set('mail.mailers.smtp.scheme', $encryption === 'ssl' ? 'smtps' : 'smtp');
        }
    }

    private function applyFrom(): void
    {
        $this->set('mail.from.address', $this->settings->get(self::FROM_ADDRESS));
        $this->set('mail.from.name', $this->settings->get(self::FROM_NAME));
    }

    /**
     * A blank setting means "whatever `.env` says", never an empty host.
     */
    private function set(string $path, ?string $value): void
    {
        if ($value === null || trim($value) === '') {
            return;
        }

        $this->config->set($path, trim($value));
    }

    /**
     * The port is stored as text like every other setting, but the transport
     * is built with an integer - so it is cast here rather than relying on a
     * loose comparison somewhere inside the mailer.
     */
    private function setPort(?string $value): void
    {
        if ($value === null || trim($value) === '' || ! ctype_digit(trim($value))) {
            return;
        }

        $this->config->set('mail.mailers.smtp.port', (int) trim($value));
    }
}
