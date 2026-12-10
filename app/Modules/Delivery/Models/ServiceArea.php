<?php

declare(strict_types=1);

namespace Florex\Delivery\Models;

use App\Support\Casts\MoneyCast;
use App\Support\Money;
use Florex\Delivery\Enums\ServiceAreaType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A city, a state, or all of India that FLOREX delivers to.
 *
 * @property ServiceAreaType $type
 * @property string|null $state
 * @property string|null $district
 * @property Money|null $delivery_charge_paise
 * @property bool $is_active
 */
#[Fillable(['type', 'state', 'district', 'delivery_charge_paise', 'is_active'])]
class ServiceArea extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ServiceAreaType::class,
            'delivery_charge_paise' => MoneyCast::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * "Nashik, Maharashtra", "Maharashtra" or "All over India".
     */
    public function displayName(): string
    {
        return match ($this->type) {
            ServiceAreaType::City => $this->district.', '.$this->state,
            ServiceAreaType::State => (string) $this->state,
            ServiceAreaType::Country => ServiceAreaType::Country->label(),
        };
    }
}
