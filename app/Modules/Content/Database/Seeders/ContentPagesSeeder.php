<?php

declare(strict_types=1);

namespace Florex\Content\Database\Seeders;

use Florex\Content\Models\Page;
use Illuminate\Database\Seeder;

/**
 * The prototype information pages, as editable CMS rows.
 *
 * The policy wording is the prototype placeholder text: it is explicitly not
 * approved legal copy, and the client replaces it in admin before launch.
 */
class ContentPagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $page) {
            Page::query()->updateOrCreate(['slug' => $page['slug']], $page);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function pages(): array
    {
        return [
            [
                'slug' => 'about',
                'title' => 'About FLOREX',
                'body' => $this->about(),
                'is_published' => true,
                'meta_title' => 'About FLOREX | Flower Exchange',
                'meta_description' => 'FLOREX brings bouquets, roses, garlands and seasonal flowers together in one place, with scheduled delivery across serviceable Nashik PIN codes.',
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact FLOREX',
                'body' => $this->contact(),
                'is_published' => true,
                'meta_title' => 'Contact FLOREX',
                'meta_description' => 'Talk to the FLOREX team about flower selection, advance booking and delivery availability.',
            ],
            [
                'slug' => 'delivery',
                'title' => 'Delivery Information',
                'body' => $this->delivery(),
                'is_published' => true,
                'meta_title' => 'Delivery Information | FLOREX',
                'meta_description' => 'FLOREX supports advance booking and scheduled delivery to eligible serviceable PIN codes.',
            ],
            [
                'slug' => 'policies',
                'title' => 'Policies & Customer Information',
                'body' => $this->policies(),
                'is_published' => true,
                'meta_title' => 'Policies | FLOREX',
                'meta_description' => 'Privacy, terms, cancellation and refund, and delivery policy information for the FLOREX store.',
            ],
        ];
    }

    private function about(): string
    {
        return <<<'HTML'
            <p class="kicker">THE FLOWER EXCHANGE</p>
            <h2>Every flower has a moment. We help you make it memorable.</h2>
            <p>FLOREX brings together bouquets, roses, garlands and seasonal flower selections in one
            easy-to-explore online destination. Whether you are celebrating, expressing gratitude or
            simply brightening someone's day, discover flowers for moments that matter.</p>
            <p>FLOREX manages its catalogue, product information, stock, order preparation and delivery
            planning, with an initial service area focused on configured PIN codes in Nashik, Maharashtra.</p>
            <h3>01 - Discover: find your flowers</h3>
            <p>Explore flower types, colours, bouquets and curated collections. Product prices are visible
            to every visitor.</p>
            <h3>02 - Plan: choose your moment</h3>
            <p>Select a serviceable delivery location and book an available future delivery date and time slot.</p>
            <h3>03 - Enjoy: make it meaningful</h3>
            <p>Complete your prepaid order and keep track of your purchase through your FLOREX customer account.</p>
            HTML;
    }

    private function contact(): string
    {
        return <<<'HTML'
            <p class="kicker">CONTACT FLOREX</p>
            <h2>Let us make your next flower order easy.</h2>
            <p>Our team can help you find the right flowers and understand advance booking and delivery
            availability.</p>
            <ul>
                <li><b>Location:</b> Nashik, Maharashtra, India</li>
                <li><b>Email:</b> hello@florex.example</li>
                <li><b>Delivery area:</b> configured Nashik PIN codes</li>
            </ul>
            <h3>Quick help</h3>
            <p>For common questions about orders, payments and delivery, visit our FAQs.</p>
            HTML;
    }

    private function delivery(): string
    {
        return <<<'HTML'
            <p>FLOREX supports advance booking and scheduled delivery to eligible serviceable PIN codes.</p>
            <h3>01 - Service area</h3>
            <p>Delivery is limited to administrator-configured PIN codes in Nashik, Maharashtra.</p>
            <h3>02 - Advance booking</h3>
            <p>Orders require a future eligible delivery date. Instant or on-demand delivery is not offered.</p>
            <h3>03 - Delivery slots</h3>
            <p>Choose from available future time slots. Slot capacity, cut-offs and product lead times apply.</p>
            <p>Delivery eligibility is rechecked during checkout. The exact PIN-code list, delivery charges,
            booking window and operating slots are admin-configured business settings.</p>
            HTML;
    }

    private function policies(): string
    {
        return <<<'HTML'
            <p>Review the key policy areas for using the FLOREX customer website.</p>
            <h3>Privacy Policy</h3>
            <p>The production privacy policy will explain what customer information is collected, why it is
            used, how it is protected and how customers can exercise applicable rights. Final legal text
            requires client review.</p>
            <h3>Terms &amp; Conditions</h3>
            <p>The final terms will cover account registration, product information, advance booking,
            payment, order acceptance and customer responsibilities.</p>
            <h3>Cancellation &amp; Refunds</h3>
            <p>Cancellation cut-offs, eligible order stages, partial cancellation rules and refund timelines
            are to be finalised by FLOREX. Eligible refunds follow the payment gateway process.</p>
            <h3>Delivery Policy</h3>
            <p>Delivery is limited to configured serviceable PIN codes. Future dates, time slots, cut-offs,
            capacity and product lead times apply.</p>
            <p><em>These are policy placeholders for review, not final legal wording.</em></p>
            HTML;
    }
}
