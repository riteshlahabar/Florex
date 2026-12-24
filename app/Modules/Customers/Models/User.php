<?php

declare(strict_types=1);

namespace Florex\Customers\Models;

use Florex\Cart\Models\Wishlist;
use Florex\Catalog\Models\Review;
use Florex\Customers\Database\Factories\UserFactory;
use Florex\Customers\Enums\CustomerType;
use Florex\Orders\Models\Order;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * A FLOREX customer.
 *
 * The mobile number is the identity: there is no password, and the only proof
 * of ownership is a one-time code sent to it on WhatsApp (decision D20). The
 * email address is a contact. The number an order is delivered to lives on the
 * order itself.
 *
 * is_active is deliberately not mass assignable: only an admin may disable a
 * customer, and never a sign-in. Nor is avatar: only the avatar Actions set
 * it, with a path ImageStore produced, never a value from request data.
 */
#[Fillable(['email', 'name', 'phone', 'customer_type', 'business_name', 'gstin', 'last_login_at'])]
#[UseFactory(UserFactory::class)]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'customer_type' => CustomerType::class,
            'last_login_at' => 'datetime',
        ];
    }

    /** @return HasMany<Address, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /** @return HasMany<DeviceToken, $this> */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return HasMany<Wishlist, $this> */
    public function wishlistItems(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }
}
