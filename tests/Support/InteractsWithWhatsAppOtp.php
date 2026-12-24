<?php

declare(strict_types=1);

namespace Tests\Support;

use Florex\Notifications\Contracts\WhatsAppSender;
use PHPUnit\Framework\Assert;

/**
 * Reads the code out of the WhatsApp message FLOREX just sent.
 *
 * The code is stored only as a hash, which is the point - so a test cannot
 * look it up in the database and has to read it where the customer does. A
 * message that lost its `{code}` placeholder would fail here, not silently ship.
 */
trait InteractsWithWhatsAppOtp
{
    protected FakeWhatsApp $whatsApp;

    protected function fakeWhatsApp(): void
    {
        $this->whatsApp = new FakeWhatsApp;
        $this->app->instance(WhatsAppSender::class, $this->whatsApp);
    }

    protected function whatsAppOtpCode(string $phone): string
    {
        $messages = $this->whatsApp->messagesTo($phone);

        Assert::assertNotEmpty($messages, "No sign-in code was sent to {$phone}.");
        Assert::assertSame(1, preg_match('/\b(\d{4,8})\b/', (string) end($messages), $match), 'The message carried no code.');

        return $match[1];
    }

    /**
     * The sign-up fields, as the website form and the API take them.
     *
     * @param  array<string, string>  $changes
     * @return array<string, string>
     */
    protected function signUpFields(array $changes = []): array
    {
        return [
            'name' => 'Asha Kulkarni',
            'email' => 'asha@example.com',
            'customer_type' => 'individual',
            ...$changes,
        ];
    }
}
