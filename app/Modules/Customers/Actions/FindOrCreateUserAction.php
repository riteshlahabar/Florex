<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Customers\Exceptions\CustomerDisabledException;
use Florex\Customers\Models\User;
use Florex\Customers\Repositories\UserRepository;
use Florex\Customers\Support\EmailAddress;
use Illuminate\Support\Facades\DB;

/**
 * The customer behind a verified email address, created if FLOREX has not seen
 * it before. Used by CompleteSignInAction for sign-ups (decision D4).
 *
 * The address must be the one VerifyEmailOtpAction returned, never a field from
 * the request body - an address nobody proved they own is a sign-in as anyone.
 */
class FindOrCreateUserAction
{
    public function __construct(private readonly UserRepository $users) {}

    /**
     * @param  string  $email  an address a verified code proved ownership of
     *
     * @throws CustomerDisabledException
     */
    public function handle(string $email, ?string $name = null): User
    {
        $email = EmailAddress::normalise($email);

        return DB::transaction(function () use ($email, $name): User {
            $user = $this->users->findByEmail($email);

            if ($user === null) {
                return $this->users->create([
                    'email' => $email,
                    'name' => $name ?? '',
                    'last_login_at' => now(),
                ]);
            }

            if (! $user->is_active) {
                throw CustomerDisabledException::make();
            }

            /*
             | A returning customer's name is not overwritten from the form.
             | They may have corrected it in their account, and the sign-in
             | sign-up form's name field would quietly undo that. It is only
             | filled in when the account has never had one.
             */
            $attributes = ['last_login_at' => now()];

            if (trim((string) $user->name) === '' && $name !== null) {
                $attributes['name'] = $name;
            }

            $this->users->update($user, $attributes);

            return $user->refresh();
        });
    }
}
