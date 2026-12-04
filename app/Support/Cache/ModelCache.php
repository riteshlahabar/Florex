<?php

declare(strict_types=1);

namespace App\Support\Cache;

use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Caches Eloquent reads as plain attribute rows and rehydrates them on the way
 * out.
 *
 * Caching the models themselves does not work: Laravel 13 ships
 * `cache.serializable_classes => false`, so every cache driver that serializes
 * calls unserialize() with `allowed_classes: false` and a cached model comes
 * back as __PHP_Incomplete_Class. The write succeeds, so the failure appears on
 * the *second* request - a page that is green on a cold cache and 500 once warm.
 *
 * Widening that flag would hand back the gadget-chain attack surface it exists
 * to close, so we cache primitives instead. Rows are stored as raw, uncast
 * database attributes (`getAttributes()`, never `toArray()`, which would apply
 * casts and then hydrate wrong values back), the payload is smaller, and a
 * change to a model's shape cannot poison a warm cache.
 */
final class ModelCache
{
    /**
     * One model, or null. A miss is not cached - `remember` treats null as a
     * miss anyway, so caching it would only add a write that never reads back.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  Closure(): (TModel|null)  $query
     * @return TModel|null
     */
    public static function rememberOne(string $key, string $model, Closure $query): ?Model
    {
        $row = Cache::rememberForever($key, function () use ($query): ?array {
            $found = $query();

            return $found?->getAttributes();
        });

        if (! is_array($row) || $row === []) {
            return null;
        }

        return $model::hydrate([$row])->first();
    }

    /**
     * A flat list of models.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  Closure(): Collection<int, TModel>  $query
     * @return Collection<int, TModel>
     */
    public static function rememberMany(string $key, string $model, Closure $query): Collection
    {
        $rows = Cache::rememberForever(
            $key,
            fn (): array => $query()->map(fn (Model $each): array => $each->getAttributes())->all()
        );

        return $model::hydrate(is_array($rows) ? $rows : []);
    }

    /**
     * A two-level tree, rebuilt after the cache read.
     *
     * The query must return **every** row, parents and children together, in
     * the order they should appear. Relations do not survive hydration, so the
     * nesting is reassembled here rather than cached.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  Closure(): Collection<int, TModel>  $query
     * @return Collection<int, TModel>
     */
    public static function rememberTree(
        string $key,
        string $model,
        Closure $query,
        string $parentKey = 'parent_id',
        string $childrenRelation = 'children',
    ): Collection {
        $rows = Cache::rememberForever(
            $key,
            fn (): array => $query()->map(fn (Model $each): array => $each->getAttributes())->all()
        );

        $all = $model::hydrate(is_array($rows) ? $rows : []);
        $childrenByParent = $all
            ->filter(fn (Model $each) => $each->getAttribute($parentKey) !== null)
            ->groupBy(fn (Model $each) => $each->getAttribute($parentKey));

        return $all
            ->filter(fn (Model $each): bool => $each->getAttribute($parentKey) === null)
            ->each(function (Model $each) use ($childrenByParent, $childrenRelation, $model): void {
                $children = $childrenByParent->get($each->getKey(), new Collection);

                $each->setRelation(
                    $childrenRelation,
                    $children instanceof Collection ? $children : $model::newCollection($children->all())
                );
            })
            ->values();
    }
}
