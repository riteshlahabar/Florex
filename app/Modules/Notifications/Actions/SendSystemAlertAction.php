<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use App\Support\Dates;
use App\Support\Mail\RuntimeMailConfig;
use Florex\Notifications\Data\RenderedMessage;
use Florex\Notifications\Data\SystemAlert;
use Florex\Notifications\Mail\TemplatedMail;
use Florex\Notifications\Support\AlertThrottle;
use Florex\Notifications\Support\StaffAlertRecipients;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Emails staff about the system itself. Sent straight away and not through the
 * queue, because a stopped queue is one of the things it reports.
 *
 * Never throws, and never reports its own failure as an error: that would raise
 * the next alert. One instance for the whole request (see MonitoringHooks).
 */
class SendSystemAlertAction
{
    private const SMTP_TIMEOUT_SECONDS = 15;

    private bool $sending = false;

    public function __construct(
        private readonly AlertThrottle $throttle,
        private readonly StaffAlertRecipients $recipients,
        private readonly RuntimeMailConfig $mailConfig,
        private readonly MailFactory $mail,
        private readonly Config $config,
    ) {}

    /**
     * @return bool true when at least one member of staff was emailed
     */
    public function handle(SystemAlert $alert): bool
    {
        if ($this->sending || ! $this->config->get('monitoring.enabled')) {
            return false;
        }

        $this->sending = true;

        try {
            return $this->claimAndSend($alert);
        } catch (Throwable $e) {
            $this->logFailure($alert, $e);

            return false;
        } finally {
            $this->sending = false;
        }
    }

    private function claimAndSend(SystemAlert $alert): bool
    {
        $held = $this->throttle->claim($alert);

        if ($held === null) {
            return false;
        }

        try {
            return $this->send($alert, $held);
        } catch (Throwable $e) {
            $this->throttle->failed($alert, $held);

            throw $e;
        }
    }

    private function send(SystemAlert $alert, int $held): bool
    {
        $emails = $this->recipients->emails();

        if ($emails === []) {
            throw new RuntimeException('No staff address is set in Settings > Alerts and reminders.');
        }

        $message = new RenderedMessage(body: $this->body($alert, $held), subject: $alert->subject);
        $timeout = $this->config->get('mail.mailers.smtp.timeout');

        // A mail server that does not answer must not hold a page for a minute.
        $this->config->set('mail.mailers.smtp.timeout', self::SMTP_TIMEOUT_SECONDS);

        try {
            $this->mailConfig->apply();
            $this->mail->mailer()->to($emails)->send(new TemplatedMail($message));
        } finally {
            $this->config->set('mail.mailers.smtp.timeout', $timeout);
        }

        return true;
    }

    private function body(SystemAlert $alert, int $held): string
    {
        $lines = [$alert->body, ''];

        if ($held > 0) {
            $lines[] = "It happened {$held} more times since the last email about it.";
        }

        if ($alert->limited && $this->throttle->limitReached()) {
            $lines[] = 'This is the last email about errors this hour. There may be more: see storage/logs on the server.';
        }

        $lines[] = 'Site: '.$this->config->get('app.url').', '.Dates::dateTime(now()).' IST.';

        return implode("\n", $lines);
    }

    /**
     * The type only: a mail server's answer can repeat the user name.
     */
    private function logFailure(SystemAlert $alert, Throwable $error): void
    {
        try {
            Log::warning('A system alert could not be emailed.', [
                'alert' => $alert->subject,
                'error' => $error::class === RuntimeException::class ? $error->getMessage() : $error::class,
            ]);
        } catch (Throwable) {
            // The log is broken too. There is nobody left to tell.
        }
    }
}
