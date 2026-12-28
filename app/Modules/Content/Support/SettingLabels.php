<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use Florex\Orders\Support\OrderStatusLabel;
use Illuminate\Support\Str;

/**
 * What each setting is called on screen, and what it does.
 *
 * A key such as `orders.status_label.pending_payment` is a contract with the
 * code, the database and the export files; it means nothing to the shop owner.
 * Every admin screen names a setting through this class. A setting missing from
 * the list is shown as a readable form of its key.
 */
final class SettingLabels
{
    /** @var array<string, string> */
    private const array GROUPS = [
        'analytics' => 'Google Analytics',
        'app' => 'Mobile app',
        'brand' => 'Company profile',
        'cart' => 'Cart',
        'catalog' => 'Stock alerts',
        'checkout' => 'Checkout',
        'contact' => 'Contact details',
        'delivery' => 'Delivery',
        'errors' => 'Error pages',
        'mail' => 'Email account',
        'notifications' => 'Alerts and reminders',
        'offers' => 'Offers page',
        'orders' => 'Orders',
        'otp' => 'Sign-in codes',
        'questions' => 'Product questions',
        'reviews' => 'Product reviews',
        'seo' => 'Search engines',
        'shop' => 'Shop page',
        'social' => 'Social media',
        'topstrip' => 'Top announcement bar',
        'whatsapp' => 'WhatsApp',
    ];

    /**
     * key => [label, description]. The order status texts are in STATUSES,
     * because every one of them reads the same way.
     *
     * @var array<string, array{0: string, 1?: string}>
     */
    private const array SETTINGS = [
        'analytics.ga4_id' => ['Measurement ID', 'From Google Analytics 4, such as G-ABC1234567. Leave blank to switch analytics off.'],
        'analytics.consent_text' => ['Cookie question', 'Asked once. Nothing is sent to Google before the visitor accepts.'],
        'analytics.consent_accept' => ['Accept button'],
        'analytics.consent_decline' => ['Decline button'],
        'analytics.consent_change' => ['Change choice link', 'At the bottom of the page, to change the answer later.'],
        'app.intro_enabled' => ['Show the intro screens', 'Shown once, when a customer first opens the mobile app.'],
        'app.intro_1_title' => ['Intro screen 1: heading', 'Blank leaves this screen out.'],
        'app.intro_1_text' => ['Intro screen 1: text'],
        'app.intro_1_image' => ['Intro screen 1: picture'],
        'app.intro_2_title' => ['Intro screen 2: heading', 'Blank leaves this screen out.'],
        'app.intro_2_text' => ['Intro screen 2: text'],
        'app.intro_2_image' => ['Intro screen 2: picture'],
        'app.intro_3_title' => ['Intro screen 3: heading', 'Blank leaves this screen out.'],
        'app.intro_3_text' => ['Intro screen 3: text'],
        'app.intro_3_image' => ['Intro screen 3: picture'],

        'brand.copyright' => ['Copyright line', 'Shown at the bottom of every page.'],
        'brand.favicon' => ['Browser tab icon'],
        'brand.footer_blurb' => ['Footer text', 'Shown under the tagline in the footer.'],
        'brand.logo' => ['Logo'],
        'brand.name' => ['Brand name'],
        'brand.tagline' => ['Tagline'],

        'cart.expiry_days' => ['Keep a cart for (days)', 'How long a cart is kept before it expires.'],

        'catalog.low_stock_threshold' => ['Low stock alert level', 'You are alerted when this many or fewer are left, and the shop shows "Low stock".'],

        'checkout.confirmation_notice' => ['Confirmation notice', 'Shown at checkout and after an order is placed.'],
        'checkout.notice_text' => ['Booking notice', 'Shown in the cart and at checkout.'],
        'checkout.payment_methods' => ['Online payment methods', 'A list in JSON format. Change only the words on the right of each colon.'],
        'checkout.prepaid_notice' => ['Payment notice', 'Shown in the cart and beside the payment choices. The standard text changes by itself while online payment is not set up; your own text is shown as written.'],

        'contact.address' => ['Address', 'House or shop number, building and street.'],
        'contact.area' => ['Area/Locality'],
        'contact.city' => ['City/Village'],
        'contact.delivery_area' => ['Delivery area text', 'Shown on the contact page.'],
        'contact.district' => ['District'],
        'contact.email' => ['Contact email'],
        'contact.landmark' => ['Landmark'],
        'contact.phone' => ['Contact phone'],
        'contact.pincode' => ['PIN code'],
        'contact.state' => ['State'],
        'contact.topics' => ['Contact form topics', 'What a customer can write to you about. A list in JSON format.'],
        'contact.whatsapp' => ['WhatsApp number'],

        'delivery.badge_text' => ['Delivery badge text', 'Shown on the shop page.'],
        'delivery.day_friday' => ['Deliver on Friday'],
        'delivery.day_monday' => ['Deliver on Monday'],
        'delivery.day_saturday' => ['Deliver on Saturday'],
        'delivery.day_sunday' => ['Deliver on Sunday'],
        'delivery.day_thursday' => ['Deliver on Thursday'],
        'delivery.day_tuesday' => ['Deliver on Tuesday'],
        'delivery.day_wednesday' => ['Deliver on Wednesday'],
        'delivery.default_charge_paise' => ['Default delivery charge (₹)', 'In rupees, such as 50 or 49.50. Used for a PIN code that has no charge of its own.'],
        'delivery.earliest_delivery_text' => ['Earliest delivery text', 'Shown on the product page.'],
        'delivery.free_delivery_threshold_paise' => ['Free delivery from (₹)', 'In rupees. Orders of this amount or more are delivered free. 0 means never free.'],
        'delivery.max_advance_days' => ['Book ahead up to (days)', 'The furthest delivery date a customer can choose.'],
        'delivery.min_lead_days' => ['Minimum notice (days)', '1 means the earliest delivery is tomorrow.'],
        'delivery.min_notice_hours' => ['Minimum notice (hours)', 'Hours needed before a delivery slot starts, on top of the notice in days. 0 means none.'],
        'delivery.near_full_percent' => ['Slot nearly full at (%)', 'A delivery slot booked to this level is marked nearly full and raises an alert.'],
        'delivery.order_cutoff_time' => ['Order cut-off time', 'HH:MM, 24-hour, such as 17:00. An order after this time counts as placed the next day. Empty means no cut-off.'],
        'delivery.pin_check_help' => ['PIN code help text', 'Shown beside the PIN code box.'],

        'mail.encryption' => ['Encryption'],
        'mail.from_address' => ['Sender email address', 'Customers see emails coming from this address.'],
        'mail.from_name' => ['Sender name'],
        'mail.host' => ['Mail server (SMTP host)', 'Given by your email provider.'],
        'mail.mailer' => ['How emails are sent'],
        'errors.home_button' => ['Home button text'],
        'errors.not_found_text' => ['Page not found: text'],
        'errors.not_found_title' => ['Page not found: heading', 'Shown when a link is broken or a page was removed.'],
        'errors.server_error_text' => ['Server error: text'],
        'errors.server_error_title' => ['Server error: heading', 'Shown when the shop fails to load a page.'],
        'errors.shop_button' => ['Shop button text'],

        'mail.password' => ['Password'],
        'mail.port' => ['Port', 'Usually 587 or 465.'],
        'mail.username' => ['Username'],

        'notifications.admin_alert_emails' => ['Staff alert emails', 'Separate several addresses with commas. Blank sends no alerts.'],
        'notifications.reminder_hour' => ['Delivery reminder hour', 'Sent the day before delivery, in 24-hour time: 18 is 6 pm.'],

        'orders.cancellation_cutoff_hours' => ['Cancellation cut-off (hours)', 'How long before delivery a customer can still cancel.'],
        'orders.max_open_per_customer' => ['Unpaid orders allowed per customer', 'Orders waiting for payment one customer can hold at once. 0 means no limit.'],
        'orders.minimum_order_paise' => ['Minimum order amount (₹)', 'In rupees. 0 means no minimum.'],
        'orders.payment_window_minutes' => ['Time to pay online (minutes)', 'An online order not paid in this time expires.'],

        'otp.code_length' => ['Number of digits', 'Between 4 and 8.'],
        'otp.message' => ['WhatsApp message', 'Keep {code} and {minutes}: they are filled in when the message is sent.'],
        'otp.max_attempts' => ['Wrong tries allowed', 'After this many the customer needs a new code.'],
        'otp.resend_seconds' => ['Wait before a new code (seconds)'],
        'otp.ttl_minutes' => ['Code valid for (minutes)'],

        'seo.default_description' => ['Default page description', 'Shown under the page title in search results.'],
        'seo.default_title' => ['Default page title'],
        'seo.share_image' => ['Sharing picture', 'Shown when a page without its own picture is shared on social media. Best at 1200 × 630 px.'],

        'offers.banner_coupon_code' => ['Coupon to promote', 'A coupon code. The banner shows only while that coupon can be used; leave blank for no banner.'],
        'offers.banner_title' => ['Banner heading'],
        'offers.banner_text' => ['Banner text'],

        'questions.title' => ['Heading'],
        'questions.intro' => ['Line under the heading'],
        'questions.empty' => ['No questions yet'],
        'questions.answer_label' => ['Answer heading'],
        'questions.form_title' => ['Form heading'],
        'questions.field_label' => ['Question box label'],
        'questions.field_placeholder' => ['Question box hint'],
        'questions.submit_button' => ['Submit button'],
        'questions.sign_in_link' => ['Sign-in link', 'What a visitor who is not signed in sees.'],
        'questions.thanks' => ['Thank-you message', 'Shown after a question is sent.'],
        'questions.report_link' => ['Report link', 'Beside each review, question and answer.'],
        'questions.report_title' => ['Report page heading'],
        'questions.report_intro' => ['Report page text'],
        'questions.report_reason_label' => ['Report reason label'],
        'questions.report_reason_placeholder' => ['Report reason hint'],
        'questions.report_note_label' => ['Report details label'],
        'questions.report_button' => ['Report button'],
        'questions.report_thanks' => ['Report thank-you message'],
        'questions.report_already' => ['Already reported message'],
        'questions.reason_spam' => ['Report reason: spam'],
        'questions.reason_offensive' => ['Report reason: offensive'],
        'questions.reason_wrong' => ['Report reason: wrong'],
        'questions.reason_other' => ['Report reason: other'],

        'reviews.body_label' => ['Review box label'],
        'reviews.body_placeholder' => ['Review box hint'],
        'reviews.form_title' => ['Form heading', 'Also the link on a delivered order\'s items.'],
        'reviews.own_approved' => ['Already reviewed: published'],
        'reviews.own_pending' => ['Already reviewed: waiting', 'Shown instead of the form while the review waits for approval.'],
        'reviews.own_rejected' => ['Already reviewed: not published'],
        'reviews.rating_label' => ['Star rating label'],
        'reviews.reviewed_label' => ['Reviewed mark', 'Shown on a delivered order\'s item the customer has reviewed.'],
        'reviews.sign_in_link' => ['Sign-in link', 'What a visitor who is not signed in sees.'],
        'reviews.submit_button' => ['Submit button'],
        'reviews.thanks' => ['Thank-you message', 'Shown after a review is sent.'],

        'shop.empty_state_text' => ['No results: text'],
        'shop.empty_state_title' => ['No results: heading', 'Shown when a search finds nothing.'],
        'shop.help_card_text' => ['Help card: text'],
        'shop.help_card_title' => ['Help card: heading', 'The card beside the product list.'],
        'shop.per_page' => ['Products per page'],
        'shop.search_placeholder' => ['Search box hint'],
        'shop.sort_options' => ['Sort choices', 'A list in JSON format. Change only the words on the right of each colon.'],

        'social.facebook' => ['Facebook link'],
        'social.instagram' => ['Instagram link'],
        'social.youtube' => ['YouTube link'],

        'topstrip.enabled' => ['Show the bar'],
        'topstrip.text' => ['Bar text', 'Shown across the top of every page.'],

        'whatsapp.api_key' => ['API key'],
        'whatsapp.service_url' => ['Service address', 'Where your WhatsApp service runs, such as https://wa.example.com.'],
    ];

    private const string STATUS_PREFIX = OrderStatusLabel::SETTING_PREFIX;

    private const string OLD_ORDERS = 'Used only in the history of older orders.';

    /**
     * Each order status as staff know it, and when its text is shown.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const array STATUSES = [
        'awaiting_confirmation' => ['Awaiting confirmation', 'Shown while the order waits for you to accept it.'],
        'cancelled' => ['Cancelled', 'Shown when the order is cancelled.'],
        'completed' => ['Completed', 'Shown when a delivered order is closed.'],
        'confirmed' => ['Confirmed', 'Shown when the order is accepted.'],
        'delivered' => ['Delivered', 'Shown when the order is delivered.'],
        'delivery_assigned' => ['Delivery assigned', 'Shown when someone is chosen to deliver the order.'],
        'delivery_failed' => ['Delivery failed', 'Shown when the order could not be handed over.'],
        'dispatched' => ['Dispatched', 'Shown when the order has left the shop.'],
        'expired' => ['Expired', 'Shown when an online order was not paid in time.'],
        'out_for_delivery' => ['Out for delivery', self::OLD_ORDERS],
        'packed' => ['Packed', 'Shown when the order is packed.'],
        'paid' => ['Paid', self::OLD_ORDERS],
        'payment_failed' => ['Payment failed', self::OLD_ORDERS],
        'pending_payment' => ['Awaiting payment', 'Shown while an online order is not paid yet.'],
        'preparing' => ['Preparing', self::OLD_ORDERS],
        'processing' => ['Processing', 'Shown while the order is being prepared.'],
        'quality_check' => ['Quality check', 'Shown while the flowers are checked before packing.'],
        'refunded' => ['Refunded', self::OLD_ORDERS],
        'rejected' => ['Rejected', 'Shown when the order is turned down.'],
    ];

    public static function group(string $group): string
    {
        return self::GROUPS[$group] ?? self::readable($group);
    }

    public static function label(string $key): string
    {
        if (isset(self::SETTINGS[$key])) {
            return self::SETTINGS[$key][0];
        }

        if (str_starts_with($key, self::STATUS_PREFIX)) {
            $status = Str::after($key, self::STATUS_PREFIX);

            return 'Order status text: '.(self::STATUSES[$status][0] ?? self::readable($status));
        }

        return self::readable(Str::after($key, '.'));
    }

    public static function description(string $key): ?string
    {
        return self::SETTINGS[$key][1]
            ?? self::STATUSES[Str::after($key, self::STATUS_PREFIX)][1]
            ?? null;
    }

    /**
     * Keys whose on-screen name contains the text, so a search for what the
     * admin can read finds the row.
     *
     * @return array<int, string>
     */
    public static function keysMatching(string $text): array
    {
        $keys = [
            ...array_keys(self::SETTINGS),
            ...array_map(fn (string $status): string => self::STATUS_PREFIX.$status, array_keys(self::STATUSES)),
        ];

        return array_values(array_filter($keys, fn (string $key): bool => mb_stripos(self::label($key), $text) !== false));
    }

    private static function readable(string $code): string
    {
        return Str::ucfirst(trim((string) preg_replace('/[._\-\s]+/', ' ', $code)));
    }

    private function __construct() {}
}
