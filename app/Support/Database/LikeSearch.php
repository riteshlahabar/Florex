<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * A "contains" LIKE match on a search term typed by staff, with the term's own
 * `%` and `_` matched literally.
 *
 * Without escaping, searching `50%` matches "50" followed by anything, and a
 * term of `_` or `%` matches every row - a cheap full-table scan. The term is
 * always a bound parameter; the column is a name declared in code, wrapped
 * by the grammar. `ESCAPE '!'` is spelled out because MySQL and SQLite do
 * not share a default escape character.
 */
final class LikeSearch
{
    private const ESCAPE = '!';

    public static function pattern(string $term): string
    {
        return '%'.str_replace(
            [self::ESCAPE, '%', '_'],
            [self::ESCAPE.self::ESCAPE, self::ESCAPE.'%', self::ESCAPE.'_'],
            $term,
        ).'%';
    }

    /**
     * @template TBuilder of EloquentBuilder|QueryBuilder
     *
     * @param  TBuilder  $builder
     * @return TBuilder
     */
    public static function where(EloquentBuilder|QueryBuilder $builder, string $column, string $term, string $boolean = 'and'): EloquentBuilder|QueryBuilder
    {
        $query = $builder instanceof EloquentBuilder ? $builder->getQuery() : $builder;
        $wrapped = $query->getGrammar()->wrap($column);

        return $builder->whereRaw($wrapped." like ? escape '".self::ESCAPE."'", [self::pattern($term)], $boolean);
    }

    /**
     * @template TBuilder of EloquentBuilder|QueryBuilder
     *
     * @param  TBuilder  $builder
     * @return TBuilder
     */
    public static function orWhere(EloquentBuilder|QueryBuilder $builder, string $column, string $term): EloquentBuilder|QueryBuilder
    {
        return self::where($builder, $column, $term, 'or');
    }

    private function __construct() {}
}
