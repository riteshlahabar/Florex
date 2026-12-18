<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Florex\Admin\Enums\AdminRole;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A page with several forms: the one that failed keeps what was typed and shows
 * its errors, and every other form keeps showing what is stored. And a switch
 * turned off is saved as off.
 */
class SeveralFormsOnOnePageTest extends AdminTestCase
{
    public function test_a_failed_pincode_edit_does_not_fill_the_add_form(): void
    {
        $pincode = ServicePincode::factory()->create(['pincode' => '422001', 'area_name' => 'College Road']);

        $page = $this->submit(route('admin.delivery.pincodes'), "/pincodes/{$pincode->id}", ['area_name' => 'Typed area', 'delivery_charge' => '-5']);

        $this->assertSame('Typed area', $this->value($page, route('admin.delivery.pincodes.update', $pincode), 'area_name'));
        $this->assertSame('', $this->value($page, route('admin.delivery.pincodes.store'), 'area_name'));
        $this->assertSame('', $this->value($page, route('admin.delivery.pincodes.store'), 'pincode'));
        $this->assertSame([], $this->errorsIn($page, route('admin.delivery.pincodes.store')));
    }

    public function test_a_failed_slot_edit_does_not_fill_the_add_form(): void
    {
        $slot = DeliverySlot::factory()->withCapacity(5)->create();

        $page = $this->submit(route('admin.delivery.slots'), "/slots/{$slot->id}", ['capacity' => '-1']);

        $this->assertSame('-1', $this->value($page, route('admin.delivery.slots.update', $slot), 'capacity'));
        $this->assertSame('', $this->value($page, route('admin.delivery.slots.store'), 'label'));
        $this->assertSame([], $this->errorsIn($page, route('admin.delivery.slots.store')));
    }

    public function test_a_new_pincode_and_slot_switched_off_are_saved_off(): void
    {
        $this->submit(route('admin.delivery.pincodes'), '/pincodes', ['pincode' => '422001', 'area_name' => 'College Road', 'is_active' => null]);
        $this->submit(route('admin.delivery.slots'), '/slots', [
            'label' => 'Evening', 'start_time' => '17:00', 'end_time' => '20:00', 'capacity' => '5', 'is_active' => null,
        ]);

        $this->assertFalse((bool) ServicePincode::query()->where('pincode', '422001')->sole()->is_active);
        $this->assertFalse((bool) DeliverySlot::query()->where('label', 'Evening')->sole()->is_active);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function formsWithASwitch(): array
    {
        return [
            'product' => ['admin.catalog.products.create'], 'category' => ['admin.catalog.categories.create'],
            'colour' => ['admin.catalog.colours.index'], 'banner' => ['admin.content.banners.create'],
            'faq' => ['admin.content.faqs.create'], 'menu link' => ['admin.content.menus.create'],
            'page' => ['admin.content.pages.create'], 'offer' => ['admin.offers.collections.create'], 'coupon' => ['admin.offers.coupons.create'],
            'PIN code' => ['admin.delivery.pincodes'], 'slot' => ['admin.delivery.slots'],
        ];
    }

    #[DataProvider('formsWithASwitch')]
    public function test_every_switch_submits_off_when_it_is_off(string $route): void
    {
        $page = $this->read((string) $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')->get(route($route))->assertOk()->getContent());
        $switches = $page->query('//form//input[@type="checkbox" and @role="switch" and @name]');

        $this->assertGreaterThan(0, $switches->length);

        foreach ($switches as $switch) {
            $name = $switch->getAttribute('name');
            $off = $page->query("preceding::input[@type='hidden' and @name='{$name}' and @value='0']", $switch);
            $this->assertGreaterThan(0, $off->length, "{$name} sends nothing when it is off.");
        }
    }

    /**
     * Submits a form as the page rendered it, with some fields typed over, and
     * returns the page the browser lands on. Null unticks a switch.
     *
     * @param  array<string, string|null>  $typed
     */
    private function submit(string $page, string $actionEnd, array $typed): DOMXPath
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');
        $dom = $this->read((string) $this->get($page)->assertOk()->getContent());
        $fields = [];
        $action = '';

        foreach ($dom->query('//form[@method="POST"]') as $form) {
            if (str_ends_with($form->getAttribute('action'), $actionEnd)) {
                $action = $form->getAttribute('action');

                foreach ($dom->query('.//input[@name and not(@type="file")]|.//textarea[@name]', $form) as $input) {
                    $name = $input->getAttribute('name');
                    $isCheckbox = $input->getAttribute('type') === 'checkbox';

                    if (! str_contains($name, '[') && (! $isCheckbox || ($input->hasAttribute('checked') && ! (array_key_exists($name, $typed) && $typed[$name] === null)))) {
                        $fields[$name] = $input->tagName === 'textarea' ? $input->textContent : $input->getAttribute('value');
                    }
                }

                break;
            }
        }

        $this->assertNotSame('', $action, "No form posts to {$actionEnd}.");

        $this->from($page)->post($action, [...$fields, ...array_filter($typed, fn (?string $value): bool => $value !== null)])->assertRedirect($page);

        return $this->read((string) $this->get($page)->assertOk()->getContent());
    }

    private function read(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8">'.$html);

        return new DOMXPath($dom);
    }

    private function field(DOMXPath $page, string $action, string $name, string $type = ''): DOMElement
    {
        $filter = $type === '' ? 'not(@type="hidden")' : "@type='{$type}'";
        $field = $page->query("//form[@action='{$action}']//input[@name='{$name}' and {$filter}]")->item(0);
        $this->assertInstanceOf(DOMElement::class, $field, "{$name} is not in the form posting to {$action}.");

        return $field;
    }

    private function value(DOMXPath $page, string $action, string $name): string
    {
        return $this->field($page, $action, $name)->getAttribute('value');
    }

    private function isOn(DOMXPath $page, string $action, string $name): bool
    {
        return $this->field($page, $action, $name, 'checkbox')->hasAttribute('checked');
    }

    /**
     * @return array<int, string>
     */
    private function errorsIn(DOMXPath $page, string $action): array
    {
        return array_map(
            fn (DOMElement $error): string => trim($error->textContent),
            iterator_to_array($page->query("//form[@action='{$action}']//*[contains(@class, 'invalid-feedback')]"), false),
        );
    }
}
