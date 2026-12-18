<?php

declare(strict_types=1);

namespace App\Support\Admin;

use Illuminate\Contracts\Support\MessageBag as MessageBagContract;
use Illuminate\Support\HtmlString;
use Illuminate\Support\MessageBag;

/**
 * One form on a page that has several.
 *
 * old() and $errors belong to the page, not to a form: a variant that failed
 * validation refilled the product's own Name and SKU, and "Save product" then
 * stored them. Each form posts which one it is, and reads old input and errors
 * back only when it is the one that was submitted.
 */
final class FormState
{
    public const string FIELD = '_form';

    private function __construct(
        private readonly string $id,
        private readonly bool $main,
    ) {}

    public static function for(string $id): self
    {
        return new self($id, main: false);
    }

    /**
     * The page's own form: also the answer when nothing says which form failed.
     */
    public static function main(string $id): self
    {
        return new self($id, main: true);
    }

    /**
     * The hidden input naming this form. Every form using a FormState needs it.
     */
    public function marker(): HtmlString
    {
        return new HtmlString('<input type="hidden" name="'.self::FIELD.'" value="'.e($this->id).'">');
    }

    public function old(string $field, mixed $default = null): mixed
    {
        return $this->wasSubmitted() ? old($field, $default) : $default;
    }

    public function errors(): MessageBagContract
    {
        $errors = session('errors');

        return $errors !== null && $this->wasSubmitted() ? $errors->getBag('default') : new MessageBag;
    }

    public function hasError(string $field): bool
    {
        return $this->errors()->has($field);
    }

    private function wasSubmitted(): bool
    {
        $submitted = old(self::FIELD);

        return $submitted === null ? $this->main : $submitted === $this->id;
    }
}
