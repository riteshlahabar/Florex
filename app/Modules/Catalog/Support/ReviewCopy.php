<?php

declare(strict_types=1);

namespace Florex\Catalog\Support;

/**
 * The words around the storefront review form.
 *
 * The owner's wording (`reviews.*` in Settings) wins. When a row is missing or
 * blank - a database seeded before the review form existed - the shipped
 * wording below is shown instead. ContentSettingsSeeder seeds the settings
 * from DEFAULTS, so the two can never drift apart.
 */
final class ReviewCopy
{
    public const string SETTING_PREFIX = 'reviews.';

    /** @var array<string, string> */
    public const array DEFAULTS = [
        'form_title' => 'Write a review',
        'rating_label' => 'Your rating',
        'body_label' => 'Your review',
        'body_placeholder' => 'What did you like about these flowers? (optional)',
        'submit_button' => 'SUBMIT REVIEW',
        'sign_in_link' => 'Sign in to write a review',
        'thanks' => 'Thanks! Your review will appear after it is checked.',
        'own_pending' => 'You reviewed this product. It is waiting for approval.',
        'own_approved' => 'You reviewed this product. It is published.',
        'own_rejected' => 'You reviewed this product. It was not published.',
        'reviewed_label' => 'Reviewed',
    ];

    public static function get(string $key): string
    {
        return setting(self::SETTING_PREFIX.$key) ?: (self::DEFAULTS[$key] ?? '');
    }

    private function __construct() {}
}
