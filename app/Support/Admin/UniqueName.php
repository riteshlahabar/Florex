<?php

declare(strict_types=1);

namespace App\Support\Admin;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Names staff can tell apart, over slugs they never see.
 *
 * A rename keeps the slug, so a slug stops saying which names are in use. Names
 * are compared as names (ignoring case), and a new record whose slug is already
 * held by a renamed one gets the next free slug: red-2.
 */
final class UniqueName
{
    /**
     * @param  class-string<Model>  $model
     * @param  Closure(Builder<Model>): mixed|null  $among  the records whose names count; all of them when null
     */
    public function __construct(
        private readonly string $model,
        private readonly string $column = 'name',
        private readonly ?Closure $among = null,
    ) {}

    /**
     * Whether another record has this name. Keeping the name a record already
     * has is always allowed, so an old duplicate can still be edited -
     * but not when the record is being moved in among others.
     */
    public function isTaken(string $name, ?Model $record = null): bool
    {
        if ($record !== null
            && $this->normalise((string) $record->getAttribute($this->column)) === $this->normalise($name)
            && ($this->among === null || $this->named($name)->whereKey($record->getKey())->exists())) {
            return false;
        }

        return $this->named($name)
            ->when($record !== null, fn (Builder $query) => $query->whereKeyNot($record?->getKey()))
            ->exists();
    }

    /**
     * The record with this name; of old duplicates, the one whose slug matches.
     */
    public function find(string $name): ?Model
    {
        $matches = $this->named($name)->orderBy('id')->get();

        return $matches->firstWhere('slug', Str::slug($name)) ?? $matches->first();
    }

    public function findBySlug(string $slug): ?Model
    {
        return $this->query()->where('slug', $slug)->first();
    }

    /**
     * The slug for a new record: the name's own, or the next free number.
     */
    public function freeSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;

        for ($n = 2; $base !== '' && $this->query()->where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }

    /**
     * @return Builder<Model>
     */
    private function named(string $name): Builder
    {
        $column = $this->query()->getQuery()->getGrammar()->wrap($this->column);

        return $this->query()
            ->whereRaw("lower({$column}) = ?", [$this->normalise($name)])
            ->when($this->among !== null, fn (Builder $query) => ($this->among)($query));
    }

    /**
     * @return Builder<Model>
     */
    private function query(): Builder
    {
        return $this->model::query();
    }

    private function normalise(string $name): string
    {
        return mb_strtolower(trim($name));
    }
}
