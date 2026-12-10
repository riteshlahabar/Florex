<?php

declare(strict_types=1);

namespace Florex\Delivery\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Where a PIN code is: its district and state, from India Post. Reference data
 * loaded by IndiaPincodesSeeder; it says nothing about whether FLOREX delivers.
 *
 * @property string $pincode
 * @property string $district
 * @property string $state
 */
#[Fillable(['pincode', 'district', 'state'])]
class IndiaPincode extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'pincode';

    protected $keyType = 'string';
}
