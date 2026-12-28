<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use App\Support\Money;
use Florex\Catalog\Enums\ProductSort;

/**
 * The shop filter set. One typed object rather than an array, so the storefront,
 * the API and the repository cannot disagree about its shape.
 *
 * The same object backs /shop, /category/{slug} and /search - the three screens
 * differ only in which fields they fill in.
 */
final readonly class ProductFilters
{
    /**
     * @param  array<int, int>  $colourIds  match ANY of these colours
     */
    public function __construct(
        public ProductSort $sort = ProductSort::Featured,
        public ?int $categoryId = null,
        public array $colourIds = [],
        public bool $availableOnly = false,
        public ?string $search = null,
        public ?int $minPaise = null,
        public ?int $maxPaise = null,
        public int $perPage = 12,
    ) {}

    /**
     * Built from request input. Every value is normalised here so no caller has
     * to trust what arrived: unknown sorts fall back, colour ids are coerced to
     * ints, and a blank search string becomes null rather than matching nothing.
     * The website's price boxes send rupees (`min_price`), the app sends paise.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromRequest(array $input, int $perPage = 12): self
    {
        $search = trim((string) ($input['q'] ?? $input['search'] ?? ''));

        return new self(
            sort: ProductSort::fromRequest($input['sort'] ?? null),
            categoryId: self::nullableInt($input['category_id'] ?? null),
            colourIds: array_values(array_filter(array_map(
                'intval',
                (array) ($input['colour_ids'] ?? $input['colours'] ?? [])
            ))),
            availableOnly: filter_var($input['available_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
            search: $search === '' ? null : $search,
            minPaise: self::nullableInt($input['min_paise'] ?? null) ?? self::rupees($input['min_price'] ?? null),
            maxPaise: self::nullableInt($input['max_paise'] ?? null) ?? self::rupees($input['max_price'] ?? null),
            perPage: $perPage,
        );
    }

    public function forCategory(int $categoryId): self
    {
        return new self(
            $this->sort,
            $categoryId,
            $this->colourIds,
            $this->availableOnly,
            $this->search,
            $this->minPaise,
            $this->maxPaise,
            $this->perPage,
        );
    }

    public function forSearch(string $term): self
    {
        return new self(
            $this->sort,
            $this->categoryId,
            $this->colourIds,
            $this->availableOnly,
            $term,
            $this->minPaise,
            $this->maxPaise,
            $this->perPage,
        );
    }

    /**
     * For anyone who may not see prices: a price sort or a price range would
     * tell them what each product costs.
     */
    public function withoutPrices(): self
    {
        return new self(
            $this->sort->sortsByPrice() ? ProductSort::Featured : $this->sort,
            $this->categoryId,
            $this->colourIds,
            $this->availableOnly,
            $this->search,
            perPage: $this->perPage,
        );
    }

    public function hasColourFilter(): bool
    {
        return $this->colourIds !== [];
    }

    public function hasPriceFilter(): bool
    {
        return $this->minPaise !== null || $this->maxPaise !== null;
    }

    /**
     * An amount typed in rupees, in paise; null for anything else.
     */
    public static function rupees(mixed $value): ?int
    {
        $typed = is_scalar($value) ? trim((string) $value) : '';

        return preg_match('/^\d{1,7}(\.\d{1,2})?$/', $typed) === 1 ? Money::fromRupees($typed)->paise : null;
    }

    private static function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
