<?php

declare(strict_types=1);

namespace Florex\Delivery\Actions;

use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Repositories\Admin\PincodeAdminRepository;
use Florex\Delivery\Repositories\PincodeRepository;
use Illuminate\Validation\ValidationException;

/**
 * Permanently deletes a serviceable PIN code - only when nothing uses it.
 *
 * Orders and saved addresses carry the PIN by value. Deleting a PIN they use
 * would leave a customer's saved address pointing at an area FLOREX no longer
 * knows, so any use blocks the delete and the admin is offered switching the
 * PIN off instead, which is reversible.
 */
class DeletePincodeAction
{
    public const string IN_USE = 'This PIN code is in use on orders or saved addresses - switch it off instead.';

    public function __construct(
        private readonly PincodeAdminRepository $admin,
        private readonly PincodeRepository $pincodes,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(ServicePincode $pincode): void
    {
        if ($this->admin->isInUse($pincode->pincode)) {
            // Not keyed `pincode`: that would land on the add form's PIN field.
            throw ValidationException::withMessages(['delete' => self::IN_USE]);
        }

        $this->admin->delete($pincode);

        $this->pincodes->forget();
    }
}
