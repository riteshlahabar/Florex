<?php

declare(strict_types=1);

namespace App\Support\Admin\Concerns;

use App\Support\Admin\UniqueName;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * For admin forms with no slug field: the slug stays in the backend.
 *
 * A new record gets one from its name, numbered when a renamed record still
 * holds it; an edited record keeps its own, so a rename never breaks a shop
 * link. Whether a name is in use is asked of the names (uniqueName()), because
 * after a rename the slug no longer says.
 */
trait DerivesSlug
{
    /**
     * @param  array<int, string>  $reserved  addresses never numbered round, so the slug rule refuses them
     */
    protected function deriveSlug(UniqueName $names, string $nameField, string $routeParameter, array $reserved = []): void
    {
        $slug = trim((string) $this->input('slug', ''));
        $record = $this->route($routeParameter);

        if ($slug === '') {
            $name = (string) $this->input($nameField, '');
            $slug = match (true) {
                $record instanceof Model => (string) $record->getAttribute('slug'),
                in_array(Str::slug($name), $reserved, true) => Str::slug($name),
                default => $names->freeSlug($name),
            };
        }

        $this->merge(['slug' => $slug]);
    }

    /**
     * Refuses a name another record already has.
     */
    protected function uniqueName(UniqueName $names, string $routeParameter, string $message): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($names, $routeParameter, $message): void {
            $record = $this->route($routeParameter);

            if (is_string($value) && $names->isTaken($value, $record instanceof Model ? $record : null)) {
                $fail($message);
            }
        };
    }

    protected function showSlugErrorsOn(string $nameField): Closure
    {
        return function (Validator $validator) use ($nameField): void {
            $errors = $validator->errors();

            // An empty name already has its own message.
            if (! $errors->has($nameField)) {
                foreach ($errors->get('slug') as $message) {
                    $errors->add($nameField, $message);
                }
            }

            $errors->forget('slug');
        };
    }
}
