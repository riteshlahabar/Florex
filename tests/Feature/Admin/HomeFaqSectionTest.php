<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Faq;
use Florex\Content\Models\HomeSection;
use Florex\Content\Repositories\FaqRepository;
use Illuminate\Testing\TestResponse;

/**
 * The FAQs are edited as one list on the homepage FAQ section's form; the
 * FAQs menu is gone. The `faqs` table stays the one source the FAQ page, the
 * API and the homepage block read.
 */
class HomeFaqSectionTest extends AdminTestCase
{
    public function test_the_faqs_menu_and_screen_are_gone(): void
    {
        $routes = collect(config('admin-nav'))->flatMap(fn (array $group): array => array_column($group['items'] ?? [], 'route'))->all();

        $this->assertNotContains('admin.content.faqs.index', $routes);
        $this->asEditor()->get('/admin/content/faqs')->assertNotFound();
    }

    public function test_the_form_lists_the_questions_in_order_with_their_switches(): void
    {
        [$first, $second] = $this->twoFaqs();

        $html = (string) $this->asEditor()->get(route('admin.content.home.edit', $this->section()))->assertOk()->getContent();

        $this->assertLessThan(strpos($html, 'value="'.$second->question.'"'), strpos($html, 'value="'.$first->question.'"'));
        $this->assertStringContainsString('name="faqs[f'.$first->id.'][is_active]" value="1" checked', $html);
        $this->assertStringContainsString('data-faq-template', $html);
        $this->assertStringContainsString('admin/js/home-faqs.js', $html);
        $this->assertMatchesRegularExpression('/class="col-md-6"[^>]*>\s*<label class="form-label" for="faqs-f'.$first->id.'-question"/', $html);
    }

    public function test_questions_are_added_edited_removed_and_reordered_in_one_save(): void
    {
        [$first, $second] = $this->twoFaqs();
        $gone = Faq::query()->create(['category' => 'Old', 'question' => 'Is this still here?', 'answer' => 'No.', 'sort_order' => 3, 'is_active' => true]);
        app(FaqRepository::class)->groupedActive();

        $this->save($this->section(), [
            'n1' => ['category' => 'Payment', 'question' => 'Can I pay cash?', 'answer' => 'Yes, on delivery.', 'is_active' => '1'],
            'f'.$second->id => ['id' => $second->id, 'category' => 'Delivery', 'question' => 'Edited second?', 'answer' => 'Edited.', 'is_active' => '0'],
            'f'.$first->id => ['id' => $first->id, 'category' => 'Delivery', 'question' => $first->question, 'answer' => $first->answer, 'is_active' => '1'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Can I pay cash?', 'Edited second?', $first->question], Faq::query()->orderBy('sort_order')->pluck('question')->all());
        $this->assertFalse($second->refresh()->is_active);
        $this->assertNull(Faq::query()->find($gone->id));
        $this->assertSame(2, app(FaqRepository::class)->groupedActive()->flatten()->count(), 'The FAQ cache was cleared.');
    }

    public function test_each_row_is_validated_with_its_own_message_and_the_rows_come_back(): void
    {
        [$first] = $this->twoFaqs();
        $section = $this->section();

        $this->save($section, [
            'f'.$first->id => ['id' => $first->id, 'category' => 'Delivery', 'question' => 'Hi', 'answer' => '', 'is_active' => '1'],
            'n1' => ['category' => '', 'question' => 'A new question?', 'answer' => 'Kept text', 'is_active' => '1'],
        ])->assertSessionHasErrors([
            'faqs.f'.$first->id.'.question' => 'The question looks too short.',
            'faqs.f'.$first->id.'.answer' => 'Please enter the answer.',
            'faqs.n1.category' => 'Type a group for this question, e.g. Delivery.',
        ]);
        $this->assertSame(2, Faq::query()->count(), 'Nothing saved.');

        $html = (string) $this->asEditor()->from(route('admin.content.home.edit', $section))->followingRedirects()
            ->patch(route('admin.content.home.update', $section), $this->payload([
                'n1' => ['category' => '', 'question' => 'A new question?', 'answer' => 'Kept text', 'is_active' => '1'],
            ]))->getContent();
        $this->assertStringContainsString('value="A new question?"', $html);
        $this->assertStringContainsString('Type a group for this question, e.g. Delivery.', $html);
    }

    public function test_the_faq_page_the_home_block_and_the_api_show_the_list(): void
    {
        [$first, $second] = $this->twoFaqs();
        $this->section();
        $this->save(HomeSection::query()->sole(), [
            'f'.$second->id => ['id' => $second->id, 'category' => 'Delivery', 'question' => $second->question, 'answer' => $second->answer, 'is_active' => '1'],
            'f'.$first->id => ['id' => $first->id, 'category' => 'Delivery', 'question' => $first->question, 'answer' => $first->answer, 'is_active' => '1'],
        ])->assertSessionHasNoErrors();

        $this->get(route('faq'))->assertOk()->assertSee($first->question)->assertSee($second->question);
        $this->get(route('home'))->assertOk()->assertSeeInOrder([$second->question, $first->question]);
        $this->getJson('/api/v1/content/faqs')->assertOk()
            ->assertJsonPath('data.0.category', 'Delivery')
            ->assertJsonPath('data.0.items.0.question', $second->question);
    }

    public function test_a_role_without_the_content_ability_cannot_change_faqs(): void
    {
        [$first] = $this->twoFaqs();
        $section = $this->section();
        $this->actingAs($this->admin(AdminRole::Operations), 'admin');

        $this->get(route('admin.content.home.edit', $section))->assertForbidden();
        $this->patch(route('admin.content.home.update', $section), $this->payload([]))->assertForbidden();

        $this->assertSame(2, Faq::query()->count());
        $this->assertTrue($first->refresh()->is_active);
    }

    /**
     * @return array{0: Faq, 1: Faq}
     */
    private function twoFaqs(): array
    {
        return [
            Faq::query()->create(['category' => 'Delivery', 'question' => 'When do you deliver?', 'answer' => 'Every day.', 'sort_order' => 0, 'is_active' => true]),
            Faq::query()->create(['category' => 'Delivery', 'question' => 'Do you deliver to 422001?', 'answer' => 'Yes.', 'sort_order' => 1, 'is_active' => true]),
        ];
    }

    private function section(): HomeSection
    {
        return HomeSection::query()->firstOrCreate(['type' => HomeSectionType::FaqList->value], [
            'title' => 'Questions', 'config' => ['limit' => 5], 'sort_order' => 0, 'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function payload(array $rows): array
    {
        return ['title' => 'Questions', 'is_active' => '1', 'config' => ['limit' => '5'], 'faqs_present' => '1', 'faqs' => $rows];
    }

    /**
     * @param  array<string, array<string, mixed>>  $rows
     */
    private function save(HomeSection $section, array $rows): TestResponse
    {
        return $this->asEditor()->patch(route('admin.content.home.update', $section), $this->payload($rows));
    }

    private function asEditor(): static
    {
        return $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin');
    }
}
