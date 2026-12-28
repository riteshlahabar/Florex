<?php

declare(strict_types=1);

namespace Florex\Content\Database\Seeders;

use Florex\Catalog\Support\QuestionCopy;
use Florex\Catalog\Support\ReviewCopy;
use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\GoogleAnalytics;
use Florex\Delivery\Data\DeliveryWindow;
use Florex\Content\Support\IntroCopy;
use Florex\Orders\Support\OrderStatusLabel;
use Illuminate\Database\Seeder;

/**
 * The prototype copy, loaded as editable rows. Dynamic does not mean empty: a
 * fresh install must render like FLOREX.zip while every word stays editable in
 * admin. See decision D6.
 *
 * Razorpay keys are deliberately absent - those live in .env. The mail
 * credentials do live in settings, seeded by MailSettingsSeeder.
 */
class ContentSettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Only missing rows are added: a re-run never undoes the owner's edits.
        foreach ($this->settings() as [$key, $value, $group, $type]) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $group, 'type' => $type],
            );
        }

        // The settings map is cached whole, so a re-run must clear it.
        app(SettingsRepository::class)->forget();
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function settings(): array
    {
        return [
            ...$this->brand(),
            ...$this->contact(),
            ...$this->delivery(),
            ...$this->catalogue(),
            ...$this->shopAndCheckout(),
            ...$this->orderStatusLabels(),
            ...$this->errorPages(),
            ...$this->reviewCopy(),
            ...$this->questionCopy(),
            ...$this->analytics(),
            ...IntroCopy::rows(),
        ];
    }

    /**
     * The not-found and server-error pages. resources/views/errors/ falls back
     * to these same words when a row is missing.
     *
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function errorPages(): array
    {
        return [
            ['errors.not_found_title', 'Page not found', 'errors', SettingType::String],
            ['errors.not_found_text', 'The page you are looking for has moved or no longer exists. Browse our fresh flowers or head back home.', 'errors', SettingType::Text],
            ['errors.server_error_title', 'Something went wrong', 'errors', SettingType::String],
            ['errors.server_error_text', 'We could not load this page just now. Please try again in a few minutes.', 'errors', SettingType::Text],
            ['errors.home_button', 'BACK TO HOME', 'errors', SettingType::String],
            ['errors.shop_button', 'SHOP FLOWERS', 'errors', SettingType::String],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function brand(): array
    {
        return [
            ['brand.name', 'FLOREX', 'brand', SettingType::String],
            ['brand.tagline', 'Every Flower. Every Market. One Platform.', 'brand', SettingType::String],
            ['brand.logo', 'images/florex/florex-logo.webp', 'brand', SettingType::Image],
            ['brand.favicon', 'images/florex/florex-logo.webp', 'brand', SettingType::Image],
            ['brand.copyright', '(c) 2026 FLOREX. All rights reserved.', 'brand', SettingType::String],
            ['brand.footer_blurb', 'A thoughtful flower-shopping experience for meaningful moments.', 'brand', SettingType::Text],
            ['topstrip.enabled', '1', 'topstrip', SettingType::Boolean],
            ['topstrip.text', 'FLOREX FLOWER EXCHANGE | ADVANCE PRE-BOOKING FOR SELECT NASHIK DELIVERY PIN CODES', 'topstrip', SettingType::String],
            ['seo.default_title', 'FLOREX | Flower Exchange', 'seo', SettingType::String],
            ['seo.default_description', 'Pre-book fresh flowers, bouquets and garlands for scheduled delivery across serviceable Nashik PIN codes.', 'seo', SettingType::Text],
            ['seo.share_image', null, 'seo', SettingType::Image],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function contact(): array
    {
        return [
            // Shown in Company profile (the brand group); the keys stay contact.* for their readers.
            ['contact.address', 'Nashik, Maharashtra, India', 'brand', SettingType::String],
            // The rest of the standard address, blank for the owner to fill in.
            ['contact.area', null, 'brand', SettingType::String],
            ['contact.city', null, 'brand', SettingType::String],
            ['contact.landmark', null, 'brand', SettingType::String],
            ['contact.district', null, 'brand', SettingType::String],
            ['contact.state', null, 'brand', SettingType::String],
            ['contact.pincode', null, 'brand', SettingType::String],
            ['contact.email', 'hello@florex.example', 'brand', SettingType::String],
            ['contact.phone', null, 'brand', SettingType::String],
            ['contact.whatsapp', null, 'brand', SettingType::String],
            ['contact.delivery_area', 'Configured Nashik PIN codes', 'contact', SettingType::String],
            ['contact.topics', (string) json_encode([
                'Product enquiry', 'Order support', 'Delivery enquiry', 'Payment enquiry', 'Other',
            ]), 'contact', SettingType::Json],
            ['offers.banner_coupon_code', null, 'offers', SettingType::String],
            ['offers.banner_title', 'A little extra joy with FLOREX', 'offers', SettingType::String],
            ['offers.banner_text', 'Apply the code at checkout to see your discount.', 'offers', SettingType::String],
            ['social.facebook', null, 'social', SettingType::String],
            ['social.instagram', null, 'social', SettingType::String],
            ['social.youtube', null, 'social', SettingType::String],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function delivery(): array
    {
        return [
            // Rule 1: no same-day delivery, so the earliest selectable date is tomorrow.
            ['delivery.min_lead_days', '1', 'delivery', SettingType::Integer],
            ['delivery.max_advance_days', '30', 'delivery', SettingType::Integer],
            ['delivery.order_cutoff_time', null, 'delivery', SettingType::String],
            ['delivery.min_notice_hours', '0', 'delivery', SettingType::Integer],
            ...array_map(
                fn (string $key): array => [$key, '1', 'delivery', SettingType::Boolean],
                array_values(DeliveryWindow::WEEKDAY_SETTINGS),
            ),
            ['delivery.default_charge_paise', '5000', 'delivery', SettingType::Integer],
            // 0 = delivery is never free; otherwise orders at or above this are.
            ['delivery.free_delivery_threshold_paise', '0', 'delivery', SettingType::Integer],
            // A slot at or above this share of its capacity shows amber on the
            // admin calendar and raises the slot-near-capacity alert.
            ['delivery.near_full_percent', '80', 'delivery', SettingType::Integer],
            ['delivery.badge_text', 'Nashik delivery - selected serviceable PIN codes', 'delivery', SettingType::String],
            ['delivery.pin_check_help', 'Delivery is available only in configured Nashik service areas.', 'delivery', SettingType::String],
            ['delivery.earliest_delivery_text', 'Earliest delivery: schedule your preferred future date at checkout.', 'delivery', SettingType::String],
        ];
    }

    /**
     * Stock is indicative, not a gate - rule 5 keeps a human between a paid
     * order and a confirmed sale - so this threshold only decides when
     * operations is told to restock.
     *
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function catalogue(): array
    {
        return [
            // A variant falling to or below this count raises the low-stock
            // alert, once, on the change that takes it there.
            ['catalog.low_stock_threshold', '5', 'catalog', SettingType::Integer],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function shopAndCheckout(): array
    {
        return [
            ['shop.per_page', '12', 'shop', SettingType::Integer],
            // Keyed by Catalog\Enums\ProductSort; the shop offers the price sorts to approved customers only.
            ['shop.sort_options', (string) json_encode([
                'featured' => 'Featured',
                'newest' => 'Newest',
                'name-asc' => 'Name: A to Z',
                'name-desc' => 'Name: Z to A',
                'price-low' => 'Price: Low to High',
                'price-high' => 'Price: High to Low',
            ]), 'shop', SettingType::Json],
            ['shop.empty_state_title', 'No flowers found', 'shop', SettingType::String],
            ['shop.empty_state_text', 'Try changing your search or clearing some filters.', 'shop', SettingType::Text],
            ['shop.help_card_title', 'Need help choosing?', 'shop', SettingType::String],
            ['shop.help_card_text', 'Contact the FLOREX team for assistance with flower selection and advance booking.', 'shop', SettingType::Text],
            ['shop.search_placeholder', 'Search flowers, bouquets, garlands...', 'shop', SettingType::String],
            ['checkout.notice_text', 'Advance booking only. Same-day / instant delivery is not available. Delivery is limited to FLOREX configured Nashik PIN codes.', 'checkout', SettingType::Text],
            ['checkout.prepaid_notice', 'Online prepaid orders only.', 'checkout', SettingType::Text],
            ['checkout.confirmation_notice', 'Final stock and date availability are confirmed by FLOREX before order acceptance.', 'checkout', SettingType::Text],
            ['checkout.payment_methods', (string) json_encode([
                'upi' => 'UPI',
                'card' => 'Credit / Debit Card',
                'netbanking' => 'Net Banking',
            ]), 'checkout', SettingType::Json],
            ['cart.expiry_days', '30', 'cart', SettingType::Integer],
            ['orders.cancellation_cutoff_hours', '24', 'orders', SettingType::Integer],
            ['orders.payment_window_minutes', '15', 'orders', SettingType::Integer],
            ['orders.minimum_order_paise', '0', 'orders', SettingType::Integer],
            ['orders.max_open_per_customer', '3', 'orders', SettingType::Integer],
        ];
    }

    /**
     * Customer-facing status wording, from the list the code falls back to.
     *
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function orderStatusLabels(): array
    {
        return array_values(array_map(
            fn (string $status, string $label): array => [
                OrderStatusLabel::SETTING_PREFIX.$status, $label, 'orders', SettingType::String,
            ],
            array_keys(OrderStatusLabel::DEFAULTS),
            OrderStatusLabel::DEFAULTS,
        ));
    }

    /**
     * The words around the product page review form, from the list the code
     * falls back to.
     *
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function reviewCopy(): array
    {
        return array_values(array_map(
            fn (string $key, string $text): array => [
                ReviewCopy::SETTING_PREFIX.$key, $text, 'reviews', SettingType::String,
            ],
            array_keys(ReviewCopy::DEFAULTS),
            ReviewCopy::DEFAULTS,
        ));
    }

    /**
     * The words around product questions and reports, from the list the code
     * falls back to.
     *
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function questionCopy(): array
    {
        return array_values(array_map(
            fn (string $key, string $text): array => [
                QuestionCopy::SETTING_PREFIX.$key, $text, 'questions', SettingType::String,
            ],
            array_keys(QuestionCopy::DEFAULTS),
            QuestionCopy::DEFAULTS,
        ));
    }

    /**
     * Google Analytics: off until an ID is entered, with the consent wording.
     *
     * @return array<int, array{0: string, 1: string|null, 2: string, 3: SettingType}>
     */
    private function analytics(): array
    {
        $rows = [[GoogleAnalytics::ID_SETTING, null, 'analytics', SettingType::String]];

        foreach (GoogleAnalytics::DEFAULTS as $key => $text) {
            $rows[] = ['analytics.'.$key, $text, 'analytics', SettingType::String];
        }

        return $rows;
    }
}
