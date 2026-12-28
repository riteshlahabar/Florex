# Customers - Actions

## `SendPhoneOtpAction`

Issues a one-time code and sends it on WhatsApp. Half of authentication - see
[authentication.md](../../03-api/authentication.md) for the full threat model.

- Normalises the address, then refuses if a code was sent to it inside the cooldown
  (`OtpThrottledException`, which carries the remaining seconds)
- Retires every live code for that address, then stores the **hash** of a new one
- Digits come from `random_int`, one at a time, so a leading zero is as likely as any
  other digit
- Sends **synchronously** - a customer is waiting on the verify screen, and a queue with
  no worker would leave them waiting with nothing in the log
- On a mail failure it retires the row it just wrote and throws
  `OtpDeliveryFailedException`, so the cooldown does not block a retry for a failure that
  was FLOREX's
- Returns the seconds until another code may be asked for

## `VerifyPhoneOtpAction`

- Reads the newest row for the address; missing or consumed is `OtpInvalidException`
- Then expiry (`OtpExpiredException`), then claims one attempt atomically before comparing
  (`PhoneOtpRepository::claimAttempt`, a conditional UPDATE - parallel requests cannot share the
  last attempt); none left is
  (`OtpAttemptsExceededException`)
- Compares with `Hash::check` (constant time); a wrong code
  says which refusal it was, so a customer on their last try is told the code is finished
- Consumes the row on success - single use, conditional on `consumed_at IS NULL`; a lost race is
  `OtpInvalidException`
- **Returns the verified address**, which is the only thing a caller may treat as identity

## `FindOrCreateUserAction`

Called by the auth controller **with the address `VerifyPhoneOtpAction` returned**.

- Finds a user by `phone`, else creates one
- Updates `last_login_at`
- Fills the name only when the account has none, so the sign-in screen's optional name
  field cannot overwrite a name the customer corrected in their account
- Rejects the request if `is_active` is false
- **Never accepts an address straight from the request body**

## `UpdateProfileAction`

Name and optional contact number. Email changes are deliberately **not** supported here -
moving an account to a new address means proving ownership of that address, which a
profile form cannot do.

## `CompleteAddressPlaceAction`

Fills the city, district and state a client did not send. In order: the sent value, the
customer's saved address with the same PIN and Address, the `india_pincodes` directory, then
Nashik / Maharashtra for city and state. An unknown district stays null. Used for saved
addresses and for orders, so an installed app that predates `district` keeps working.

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

Upserts on `token`. A token held by another customer is not moved: that row is deleted, a
fresh one inserted for the current customer and a warning logged (phone changed hands). It
updates `last_seen_at` and `app_version`.

## `PruneStaleDeviceTokensAction`

Scheduled. Removes tokens unseen beyond a configurable window, and tokens FCM reported as
permanently invalid.

## `FindCustomerAddressAction`

One of the caller's saved addresses, or null when the id is not theirs (IDOR-safe). Web
checkout resolves the chosen address through it.

## `BuildAccountOverviewAction`

The account dashboard counts, through `Orders\CountCustomerOrdersAction` and
`Cart\CountWishlistItemsAction` rather than their repositories.

## `ChangeCustomerApprovalAction`

Staff's decision, under a row lock. Allowed steps are `ApprovalStatus::staffChoices()`; any other throws
`IllegalApprovalChangeException`. Suspending signs the customer out everywhere
(`EndCustomerSessionsAction`). Fires `CustomerApprovalChanged`, which notifies the customer.

`UpdateProfileAction` also takes the business details while the status is `info_requested`; saving
sends the account back to `pending` and alerts FLOREX.

## `SendAccountDeletionCodeAction`, `DeleteAccountAction`

The customer deletes their own account (D-27a), from the app or `/delete-account`. Both act on the signed-in
customer only and refuse with `AccountHasOpenOrdersException` while an order or a refund is open.
`DeleteAccountAction` checks the code, then in one transaction, with the customer's row locked, checks again,
erases, empties the `users` row and ends every session. Files are removed after the commit.

**A new table or column holding something personal must be added to this**, through an Action of its own module.
`ChangeCustomerApprovalAction` and `SetCustomerActiveAction` refuse a deleted account.

## `Support\PriceAccess`

`visible()`: may this request see prices (website session or app token)? `assertCanBuy($userId)`: reads
the database and throws `APPROVAL_REQUIRED`. Any new place that shows a price or sells must use it.
