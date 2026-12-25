<?php

declare(strict_types=1);

namespace Florex\Delivery\Models;

use Florex\Delivery\Database\Factories\DeliveryStaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One person who delivers orders. Staff only: a customer is never shown their
 * name or number.
 *
 * `is_active` is whether they still work for FLOREX, `is_available` whether they
 * can take deliveries now. Only a person with both can be given an order.
 */
#[Table('delivery_staff')]
#[Fillable(['employee_code', 'name', 'phone', 'vehicle_details', 'assigned_area', 'is_available', 'is_active'])]
#[UseFactory(DeliveryStaffFactory::class)]
class DeliveryStaff extends Model
{
    /** @use HasFactory<DeliveryStaffFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Two people may share a name; the employee ID tells them apart.
     */
    public function label(): string
    {
        return "{$this->name} ({$this->employee_code})";
    }
}
