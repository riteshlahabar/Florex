<?php

declare(strict_types=1);

namespace Florex\Content\Database\Seeders;

use Florex\Content\Models\Page;
use Illuminate\Database\Seeder;

/**
 * The prototype information pages, as editable CMS rows. Each body is the
 * prototype page's own markup (pages/about.html, delivery.html, policies.html)
 * with its inline styles moved to classes in extensions.css, so a seeded page
 * looks like the prototype and an admin edit keeps the same building blocks.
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
            <div class="about-split">
                <img src="/images/florex/mixed-celebration-bouquet.webp" alt="FLOREX celebration bouquet">
                <div>
                    <span class="flow-eyebrow">THE FLOWER EXCHANGE</span>
                    <h2>Every flower has a moment. We help you make it memorable.</h2>
                    <p>FLOREX brings together bouquets, roses, garlands and seasonal flower selections in one
                    easy-to-explore online destination. Whether you are celebrating, expressing gratitude or
                    simply brightening someone's day, discover flowers for moments that matter.</p>
                    <p>FLOREX manages its catalogue, product information, stock, order preparation and delivery
                    planning, with an initial service area focused on configured PIN codes in Nashik, Maharashtra.</p>
                    <a class="flow-btn" href="/shop">EXPLORE THE COLLECTION &rarr;</a>
                </div>
            </div>
            <div class="flow-grid">
                <article class="flow-card"><span class="flow-eyebrow">01 &middot; DISCOVER</span><h3>Find your flowers</h3>
                <p>Explore flower types, colours, bouquets and curated collections. Product prices are visible to every visitor.</p>
                <a class="flow-btn" href="/shop">Shop flowers</a></article>
                <article class="flow-card"><span class="flow-eyebrow">02 &middot; PLAN</span><h3>Choose your moment</h3>
                <p>Select a serviceable delivery location and book an available future delivery date and time slot.</p>
                <a class="flow-btn" href="/delivery">Delivery information</a></article>
                <article class="flow-card"><span class="flow-eyebrow">03 &middot; ENJOY</span><h3>Make it meaningful</h3>
                <p>Complete your prepaid order and keep track of your purchase through your FLOREX customer account.</p>
                <a class="flow-btn" href="/login">Create an account</a></article>
            </div>
            HTML;
    }

    /**
     * The intro card only: address, email, phone and delivery area are
     * contact.* settings, rendered beneath it by contact.blade.php.
     */
    private function contact(): string
    {
        return <<<'HTML'
            <span class="flow-eyebrow">CONTACT FLOREX</span>
            <h2>Let us make your next flower order easy.</h2>
            <p>Our team can help you find the right flowers and understand advance booking and delivery
            availability.</p>
            HTML;
    }

    private function delivery(): string
    {
        return <<<'HTML'
            <div class="page-grid">
                <div class="simple-card"><span class="tag">01</span><h3>Service area</h3>
                <p>Initial delivery is limited to administrator-configured PIN codes in Nashik, Maharashtra.</p></div>
                <div class="simple-card"><span class="tag">02</span><h3>Advance booking</h3>
                <p>Orders require a future eligible delivery date. Instant or on-demand delivery is not offered.</p></div>
                <div class="simple-card"><span class="tag">03</span><h3>Delivery slots</h3>
                <p>Choose from available future time slots. Slot capacity, cut-offs and product lead times apply.</p></div>
            </div>
            <div class="notice page-notice">Delivery eligibility is rechecked during checkout. The exact PIN-code list,
            delivery charges, booking window and operating slots are admin-configured business settings.</div>
            HTML;
    }

    private function policies(): string
    {
        return <<<'HTML'
            <div class="panel">
                <details class="faq-row" open><summary>Privacy Policy</summary>
                <p>The production privacy policy will explain what customer information is collected, why it is
                used, how it is protected and how customers can exercise applicable rights. Final legal text
                requires client review.</p></details>
                <details class="faq-row"><summary>Terms &amp; Conditions</summary>
                <p>The final terms will cover account registration, product information, advance booking,
                payment, order acceptance and customer responsibilities.</p></details>
                <details class="faq-row"><summary>Cancellation &amp; Refunds</summary>
                <p>Cancellation cut-offs, eligible order stages, partial cancellation rules and refund timelines
                are to be finalised by FLOREX. Eligible refunds follow the payment gateway process.</p></details>
                <details class="faq-row"><summary>Delivery Policy</summary>
                <p>Delivery is limited to configured serviceable PIN codes. Future dates, time slots, cut-offs,
                capacity and product lead times apply.</p></details>
            </div>
            <p class="page-footnote">These are policy placeholders for review, not final legal wording.</p>
            HTML;
    }
}
