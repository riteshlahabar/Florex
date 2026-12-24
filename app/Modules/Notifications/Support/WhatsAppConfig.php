<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Florex\Content\Repositories\SettingsRepository;

/**
 * Where the WhatsApp service is and the key it expects, as saved in
 * Settings > WhatsApp. The key is a `password` setting: encrypted at rest and
 * never shown again.
 */
final readonly class WhatsAppConfig
{
    public const string GROUP = 'whatsapp';

    public const string SERVICE_URL = 'whatsapp.service_url';

    public const string API_KEY = 'whatsapp.api_key';

    public function __construct(private SettingsRepository $settings) {}

    public function url(): string
    {
        return rtrim(trim((string) $this->settings->get(self::SERVICE_URL)), '/');
    }

    public function apiKey(): string
    {
        return trim((string) $this->settings->secret(self::API_KEY));
    }

    public function isComplete(): bool
    {
        return $this->url() !== '' && $this->apiKey() !== '';
    }
}
