<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use Florex\Content\Actions\ResolveHomeSectionsAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Faq;
use Florex\Content\Models\HomeSection;
use Florex\Content\Support\HomeSectionFields;
use Tests\Feature\DomainTestCase;

/**
 * The homepage FAQ block (prototype index.html #faq): active FAQs only, in
 * FAQ order, capped by the section's limit.
 */
class FaqHomeSectionTest extends DomainTestCase
{
    public function test_it_resolves_active_faqs_up_to_the_limit(): void
    {
        $this->faq('First question', 0);
        $this->faq('Second question', 1);
        $this->faq('Third question', 2);
        $this->faq('Hidden question', 3, false);
        $this->section(['limit' => 2]);

        $items = app(ResolveHomeSectionsAction::class)->handle()->first()->items;

        $this->assertSame(['First question', 'Second question'], $items->pluck('question')->all());
    }

    public function test_the_homepage_renders_the_faq_layout(): void
    {
        $this->faq('Zz Can I book ahead?', 0);
        $this->section(['intro_title' => 'Zz Here to help', 'limit' => 5]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('class="faq-layout"', false)
            ->assertSee('Zz Here to help')
            ->assertSee('Zz Can I book ahead?');
    }

    public function test_the_admin_config_is_clamped(): void
    {
        $config = HomeSectionFields::toConfig(HomeSectionType::FaqList, ['intro_title' => '  Hi  ', 'limit' => '99']);

        $this->assertSame(['intro_title' => 'Hi', 'intro_text' => null, 'limit' => 20], $config);
    }

    private function faq(string $question, int $sort, bool $active = true): void
    {
        Faq::query()->create([
            'category' => 'Shopping',
            'question' => $question,
            'answer' => 'An answer.',
            'sort_order' => $sort,
            'is_active' => $active,
        ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function section(array $config): void
    {
        HomeSection::query()->create([
            'type' => HomeSectionType::FaqList,
            'title' => 'Frequently Asked Questions',
            'config' => $config,
            'sort_order' => 0,
            'is_active' => true,
        ]);
    }
}
