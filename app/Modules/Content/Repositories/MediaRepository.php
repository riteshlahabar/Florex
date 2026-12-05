<?php

declare(strict_types=1);

namespace Florex\Content\Repositories;

use App\Support\Admin\Contracts\TableSource;
use App\Support\Admin\TableQuery;
use Florex\Content\Models\Media;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * The media library.
 *
 * Images are referenced **by path string** from several modules' columns, not
 * by foreign key - the storefront's seeded rows already worked that way. So
 * "is this file in use" cannot be a constraint; it is `usageCount()`, which
 * reads the fixed list of columns that hold image paths.
 */
class MediaRepository implements TableSource
{
    /**
     * Every column that can hold a media path. Constant: no part of a request
     * ever names a table or column here.
     *
     * @var array<string, string>
     */
    private const REFERENCES = [
        'product_images' => 'path',
        'categories' => 'image',
        'banners' => 'image',
        'offers' => 'banner',
        'settings' => 'value',
    ];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?int $uploadedBy): Media
    {
        $media = new Media($attributes);
        $media->uploaded_by = $uploadedBy;
        $media->save();

        return $media;
    }

    public function updateAlt(Media $media, ?string $alt): void
    {
        $media->update(['alt' => $alt]);
    }

    public function find(int $id): ?Media
    {
        return Media::query()->find($id);
    }

    /**
     * How many rows across the shop point at this file.
     */
    public function usageCount(string $path): int
    {
        $count = 0;

        foreach (self::REFERENCES as $table => $column) {
            $count += DB::table($table)->where($column, $path)->count();
        }

        return $count;
    }

    /**
     * Newest first, for a picker.
     *
     * @return array<string, string> path => label
     */
    public function pickerOptions(int $limit = 200): array
    {
        return Media::query()
            ->where('mime', 'like', 'image/%')
            ->latest('id')
            ->limit($limit)
            ->get(['path', 'alt'])
            ->mapWithKeys(fn (Media $media): array => [
                $media->path => $media->alt !== null && $media->alt !== '' ? "{$media->alt} ({$media->path})" : $media->path,
            ])
            ->all();
    }

    public function paginateForTable(TableQuery $query): LengthAwarePaginator
    {
        return $this->forTable($query)->paginate($query->perPage);
    }

    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->cursor();
    }

    /**
     * @return Builder<Media>
     */
    private function forTable(TableQuery $query): Builder
    {
        return Media::query()
            ->with('uploader:id,name')
            ->when($query->hasSearch(), function (Builder $builder) use ($query): void {
                $term = $query->searchTerm();

                $builder->where(fn (Builder $match) => $match
                    ->where('path', 'like', "%{$term}%")
                    ->orWhere('alt', 'like', "%{$term}%"));
            })
            ->when($query->filter('type') !== null, fn (Builder $builder) => $builder
                ->where('mime', $query->filter('type')))
            ->when(
                $query->sortColumn !== null,
                fn (Builder $builder) => $builder->orderBy($query->sortColumn, $query->sortDirection),
                fn (Builder $builder) => $builder->latest('id'),
            );
    }
}
