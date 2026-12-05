<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Content\Database\Seeders\ContentPagesSeeder;

/**
 * The information pages render inside the prototype's frame, and the seeded
 * bodies carry the prototype's own building blocks.
 */
class ContentPagesMarkupTest extends StorefrontTestCase
{
    public function test_seeded_information_pages_use_the_prototype_blocks(): void
    {
        $this->seed(ContentPagesSeeder::class);

        $this->get('/delivery')->assertOk()
            ->assertSee('class="inner-hero"', false)
            ->assertSee('class="simple-card"', false);

        $this->get('/policies')->assertOk()->assertSee('class="faq-row"', false);
        $this->get('/about')->assertOk()->assertSee('class="about-split"', false);
    }

    public function test_contact_shows_the_details_from_settings_once(): void
    {
        $this->seed(ContentPagesSeeder::class);
        $this->setSettings(['contact.email' => 'zz-help@florex.test']);

        $content = $this->get(route('contact'))->assertOk()
            ->assertSee('How can we help?')
            ->getContent();

        $this->assertSame(1, substr_count($content, '>zz-help@florex.test<'));
    }
}
