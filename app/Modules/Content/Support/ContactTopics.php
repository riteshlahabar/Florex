<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use Florex\Content\Repositories\SettingsRepository;

/**
 * The enquiry topics the contact form offers, from the admin-editable
 * `contact.topics` setting. Blank entries are dropped. Shared by the contact
 * page, its Form Request and SubmitContactFormAction, so all three offer and
 * accept the same list.
 */
class ContactTopics
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @return array<int, string>
     */
    public function offered(): array
    {
        return array_values(array_filter(
            array_map('strval', $this->settings->json('contact.topics')),
            fn (string $topic): bool => $topic !== ''
        ));
    }
}
