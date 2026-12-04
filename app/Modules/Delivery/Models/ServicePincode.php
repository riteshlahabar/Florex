<?php

declare(strict_types=1);

namespace Florex\Delivery\Models;

use App\Support\Casts\MoneyCast;
use Florex\Delivery\Database\Factories\ServicePincodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['pincode', 'area_name', 'delivery_charge_paise', 'is_active'])]
#[UseFactory(ServicePincodeFactory::class)]
class ServicePincode extends Model
{
    /** @use HasFactory<ServicePincodeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_charge_paise' => MoneyCast::class,
            'is_active' => 'boolean',
        ];
    }
}
