# Customers - Actions

## `FindOrCreateUserAction`

Called by the auth controller **after** the Firebase ID token is verified.

- Input: verified claims (`uid`, `phone_number`) only
- Finds a user by `firebase_uid`, else by `phone`, else creates one
- Updates `last_login_at`
- Rejects the request if `is_active` is false
- **Never accepts a client-supplied phone number**

## `UpdateProfileAction`

Name and optional email. Phone changes are deliberately **not** supported here - changing
the identity requires re-verification through Firebase.

## `CreateAddressAction`

- Validates the PIN against `service_pincodes` and warns (does not block) if
  unserviceable, so a customer can still save an address they may use later
- If `is_default`, clears the flag on the customer other addresses in the same transaction

## `UpdateAddressAction`

Same as create, plus **ownership check** - the address must belong to the authenticated
user. This is the IDOR guard required by the security checklist.

## `DeleteAddressAction`

Ownership check. If the deleted address was the default, promotes the most recent
remaining address.

## `RegisterDeviceTokenAction`

Upserts on `token`, reassigning it to the current user if the device changed hands, and
updates `last_seen_at` and `app_version`.

## `PruneStaleDeviceTokensAction`

Scheduled. Removes tokens unseen beyond a configurable window, and tokens FCM reported as
permanently invalid.
