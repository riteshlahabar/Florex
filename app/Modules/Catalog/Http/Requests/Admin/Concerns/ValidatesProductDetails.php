<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin\Concerns;

use App\Support\Dates;
use App\Support\Rules\IstDateTime;
use Carbon\CarbonImmutable;
use Florex\Catalog\Support\DateList;
use Florex\Delivery\Enums\DateRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

/**
 * The product form's details, labels, sale schedule, booking rules and search
 * engine fields. A field the form did not carry is left alone.
 */
trait ValidatesProductDetails
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function detailRules(): array
    {
        return [
            'flower_type' => ['nullable', 'string', 'max:80'],
            'variety' => ['nullable', 'string', 'max:80'],
            'grade' => ['nullable', 'string', 'max:40'],
            'is_seasonal' => ['nullable', 'boolean'],
            'is_popular' => ['nullable', 'boolean'],
            'is_best_selling' => ['nullable', 'boolean'],
            'available_from' => ['nullable', 'string', new IstDateTime],
            'available_until' => ['nullable', 'string', new IstDateTime],
            'lead_time_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'delivery_date_rule' => ['nullable', Rule::enum(DateRule::class)],
            'delivery_dates' => ['nullable', 'string', 'max:2000', 'required_if:delivery_date_rule,only,except', DateList::rule()],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function detailMessages(): array
    {
        return [
            'flower_type.max' => 'Please keep the flower type under 80 characters.',
            'variety.max' => 'Please keep the variety under 80 characters.',
            'grade.max' => 'Please keep the grade under 40 characters.',
            'lead_time_days.integer' => 'Lead time is a whole number of days, e.g. 3.',
            'lead_time_days.min' => 'Lead time cannot be negative.',
            'lead_time_days.max' => 'Lead time can be up to 365 days.',
            'delivery_date_rule.enum' => 'Please choose one of the listed options.',
            'delivery_dates.required_if' => 'Please list at least one date.',
            'delivery_dates.max' => 'That is too many dates.',
            'meta_title.max' => 'Please keep the page title under 255 characters.',
            'meta_description.max' => 'Please keep the page description under 255 characters.',
        ];
    }

    protected function refuseBackwardSchedule(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['available_from', 'available_until'])) {
            return;
        }

        $from = $this->moment('available_from');
        $until = $this->moment('available_until');

        if ($from !== null && $until !== null && $until->lessThanOrEqualTo($from)) {
            $validator->errors()->add('available_until', 'The end must be after the start.');
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function detailAttributes(array $validated): array
    {
        $attributes = [];

        foreach (['flower_type', 'variety', 'grade', 'meta_title', 'meta_description'] as $text) {
            if (array_key_exists($text, $validated)) {
                $attributes[$text] = $validated[$text];
            }
        }

        foreach (['is_seasonal', 'is_popular', 'is_best_selling'] as $flag) {
            if (array_key_exists($flag, $validated)) {
                $attributes[$flag] = $this->boolean($flag);
            }
        }

        foreach (['available_from', 'available_until'] as $moment) {
            if (array_key_exists($moment, $validated)) {
                $attributes[$moment] = $this->moment($moment);
            }
        }

        if (array_key_exists('lead_time_days', $validated)) {
            $attributes['lead_time_days'] = (int) $validated['lead_time_days'];
        }

        if (array_key_exists('delivery_date_rule', $validated)) {
            $rule = DateRule::tryFrom((string) $validated['delivery_date_rule']) ?? DateRule::Any;
            $attributes['delivery_date_rule'] = $rule;
            // The dates mean nothing without a rule, so they go with it.
            $attributes['delivery_dates'] = $rule === DateRule::Any ? null : DateList::parse($validated['delivery_dates'] ?? null);
        }

        return $attributes;
    }

    private function moment(string $field): ?CarbonImmutable
    {
        $typed = $this->input($field);

        try {
            return is_string($typed) && trim($typed) !== '' ? Dates::parseDateTime(trim($typed)) : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
