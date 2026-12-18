<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

/**
 * The Add / Edit coupon and offer forms lay their fields out in two columns
 * (`col-md-6`, one column on phones), with only long text, the banner and the
 * switch full width.
 */
class PromotionFormColumnsTest extends AdminTestCase
{
    public function test_the_coupon_form_pairs_its_fields_in_two_columns(): void
    {
        $html = $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.offers.coupons.create'))
            ->assertOk()
            ->getContent();

        foreach (['code', 'description', 'type', 'value', 'min_order', 'usage_limit', 'per_user_limit', 'starts_at', 'ends_at'] as $field) {
            $this->assertFieldColumn($html, $field, 'col-md-6');
        }

        $this->assertStringContainsString('data-help-fixed=', $html, 'The Type select still swaps the Discount help.');
    }

    public function test_the_offer_form_pairs_its_fields_in_two_columns(): void
    {
        $html = $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.offers.collections.create'))
            ->assertOk()
            ->getContent();

        foreach (['title', 'sort_order', 'selection_type', 'category_search', 'product_search', 'starts_at', 'ends_at'] as $field) {
            $this->assertFieldColumn($html, $field, 'col-md-6');
        }

        $this->assertStringNotContainsString('name="skus"', $html, 'Products are picked, never typed as SKUs.');

        foreach (['description'] as $field) {
            $this->assertFieldColumn($html, $field, 'col-12');
        }
    }

    /**
     * The column wrapper is the closest `data-invalid` div before the field's label.
     */
    private function assertFieldColumn(string $html, string $field, string $col): void
    {
        $label = strpos($html, 'for="'.$field.'"');
        $this->assertNotFalse($label, "No label for {$field}.");

        $before = substr($html, 0, $label);
        preg_match_all('/<div class="([^"]+)" data-invalid=/', $before, $matches);

        $this->assertSame($col, end($matches[1]), "{$field} should sit in {$col}.");
    }
}
