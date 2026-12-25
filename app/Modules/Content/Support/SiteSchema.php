<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use App\Support\Seo\JsonLd;
use Florex\Content\Models\Faq;
use Illuminate\Support\Collection;

/**
 * Structured data about the shop itself and its FAQ page, all from settings and
 * rows the owner edits.
 */
final class SiteSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function business(): array
    {
        $address = BusinessAddress::parts();

        return JsonLd::thing('Florist', [
            'name' => setting('brand.name'),
            'url' => route('home'),
            'description' => setting('seo.default_description'),
            'logo' => filled(setting('brand.logo')) ? asset(setting('brand.logo')) : null,
            'image' => filled(setting('brand.logo')) ? asset(setting('brand.logo')) : null,
            'sameAs' => array_column(SocialLinks::all(), 'url'),
            'telephone' => setting('contact.phone'),
            'email' => setting('contact.email'),
            'address' => blank($address['city']) ? null : ['@type' => 'PostalAddress', ...array_filter([
                'streetAddress' => implode(', ', array_filter([$address['full_address'], $address['area']])),
                'addressLocality' => $address['city'],
                'addressRegion' => $address['state'],
                'postalCode' => $address['pincode'],
                'addressCountry' => 'IN',
            ])],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function website(): array
    {
        return JsonLd::thing('WebSite', ['name' => setting('brand.name'), 'url' => route('home')]);
    }

    /**
     * @param  Collection<string, Collection<int, Faq>>  $groups
     * @return array<string, mixed>
     */
    public static function faqs(Collection $groups): array
    {
        return JsonLd::thing('FAQPage', [
            'mainEntity' => $groups->flatten(1)->map(fn (Faq $faq): array => [
                '@type' => 'Question',
                'name' => $faq->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->answer],
            ])->values()->all(),
        ]);
    }

    private function __construct() {}
}
