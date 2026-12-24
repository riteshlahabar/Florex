<?php

declare(strict_types=1);

namespace Florex\Notifications\Services;

use Florex\Notifications\Contracts\WhatsAppLink;
use Florex\Notifications\Contracts\WhatsAppSender;
use Florex\Notifications\Data\WhatsAppStatus;
use Florex\Notifications\Exceptions\WhatsAppFailedException;
use Florex\Notifications\Support\WhatsAppConfig;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/**
 * FLOREX's copy of the `whatsapp_web` service (Node, Baileys): it holds the
 * WhatsApp session and answers GET /status, GET /qr, POST /send and
 * POST /logout, each with the `x-api-key` header.
 */
final class WhatsAppWebService implements WhatsAppLink, WhatsAppSender
{
    private const int TIMEOUT_SECONDS = 15;

    /** The admin page polls the status, so it must not hang on a dead service. */
    private const int STATUS_TIMEOUT_SECONDS = 6;

    public function __construct(
        private readonly Http $http,
        private readonly WhatsAppConfig $config,
    ) {}

    public function send(string $phone, string $message): void
    {
        $this->ok($this->call('POST', '/send', self::TIMEOUT_SECONDS, ['phone' => '91'.$phone, 'message' => $message]));
    }

    public function status(): WhatsAppStatus
    {
        if (! $this->config->isComplete()) {
            return WhatsAppStatus::notConfigured();
        }

        try {
            $status = $this->ok($this->call('GET', '/status', self::STATUS_TIMEOUT_SECONDS));

            if ($status->json('connected') === true) {
                return new WhatsAppStatus(true, true, number: $this->text($status->json('number')));
            }

            // 404 while a code is still being made: not a failure, just "not yet".
            $qr = $this->text($this->call('GET', '/qr', self::STATUS_TIMEOUT_SECONDS)->json('qrImageDataUrl'));
        } catch (WhatsAppFailedException $e) {
            return WhatsAppStatus::unreachable($e->getMessage());
        }

        // Only an inline picture is ever put in the page, never a link.
        return new WhatsAppStatus(true, false, qr: $qr !== null && str_starts_with($qr, 'data:image/png;base64,') ? $qr : null);
    }

    public function disconnect(): void
    {
        $this->ok($this->call('POST', '/logout', self::TIMEOUT_SECONDS));
    }

    /**
     * @param  array<string, string>  $body
     */
    private function call(string $method, string $path, int $timeout, array $body = []): Response
    {
        if (! $this->config->isComplete()) {
            throw new WhatsAppFailedException('The WhatsApp service is not set up in Settings > WhatsApp.');
        }

        try {
            return $this->request($timeout)->send($method, $this->config->url().$path, $body === [] ? [] : ['json' => $body]);
        } catch (ConnectionException) {
            // The client's own message carries the full URL; staff need only this.
            throw new WhatsAppFailedException('The WhatsApp service did not answer. Check its address and that it is running.');
        }
    }

    private function request(int $timeout): PendingRequest
    {
        return $this->http
            ->withHeaders(['x-api-key' => $this->config->apiKey()])
            ->acceptJson()
            // The key must not follow a redirect to another host.
            ->withoutRedirecting()
            ->connectTimeout(min(5, $timeout))
            ->timeout($timeout);
    }

    private function ok(Response $response): Response
    {
        if ($response->successful() && $response->json('success') !== false) {
            return $response;
        }

        throw new WhatsAppFailedException($response->status() === 401
            ? 'The WhatsApp service refused the API key.'
            : ($this->text($response->json('message')) ?? 'The WhatsApp service answered with an error ('.$response->status().').'));
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
