<?php

declare(strict_types=1);

namespace Florex\Delivery\Repositories\Admin;

use App\Support\Admin\SimpleTableSource;
use Florex\Delivery\Enums\ServiceAreaType;
use Florex\Delivery\Models\ServiceArea;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends SimpleTableSource<ServiceArea>
 */
class ServiceAreaAdminRepository extends SimpleTableSource
{
    protected function model(): string
    {
        return ServiceArea::class;
    }

    /**
     * @return array<int, string>
     */
    protected function searchColumns(): array
    {
        return ['state', 'district'];
    }

    /**
     * Widest first, so "All over India" and the states read above the cities.
     */
    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('is_active')
            ->orderByRaw("case type when 'country' then 0 when 'state' then 1 else 2 end")
            ->orderBy('state')->orderBy('district');
    }

    public function find(ServiceAreaType $type, ?string $state, ?string $district): ?ServiceArea
    {
        return ServiceArea::query()->where('type', $type->value)
            ->where('state', $state)->where('district', $district)->first();
    }
}
