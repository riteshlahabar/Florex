<?php

declare(strict_types=1);

namespace App\Support\Admin\Import;

use App\Support\Admin\UniqueName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Which record a sheet row is about, under the same name rules as the form.
 *
 * A slug in the sheet decides. Without one the row matches on its name: after
 * a rename the slug of "Red" may belong to what is now "Crimson", and matching
 * on it would overwrite the wrong record.
 */
final class NamedRows
{
    public function __construct(
        private readonly UniqueName $names,
        private readonly string $noun,
    ) {}

    /**
     * @throws ValidationException when another record already has the name
     */
    public function match(?string $slug, string $name): ?Model
    {
        $existing = $slug === null ? $this->names->find($name) : $this->names->findBySlug($slug);

        if ($this->names->isTaken($name, $existing)) {
            throw ValidationException::withMessages(['file' => "Another {$this->noun} is already called \"{$name}\"."]);
        }

        return $existing;
    }

    /**
     * The slug for a row that has none: the record's own, or a free one.
     */
    public function slug(?Model $existing, string $name): string
    {
        return $existing === null ? $this->names->freeSlug($name) : (string) $existing->getAttribute('slug');
    }
}
