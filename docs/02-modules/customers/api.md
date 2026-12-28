# Customers - API

All routes require a Sanctum token unless stated. Prefix `/api/v1`.

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/auth/otp/send` | **Public.** Send a one-time code on WhatsApp. See [authentication.md](../../03-api/authentication.md) |
| `POST` | `/auth/otp/verify` | **Public.** Exchange a verified code for a Sanctum token |
| `POST` | `/auth/logout` | Revoke the current token |
| `POST` | `/auth/refresh` | Rotate the token |
| `GET` | `/me` | Current user profile |
| `PATCH` | `/me` | Update name and email. The mobile number is the identity and is **not** editable |
| `POST` | `/me/avatar` | Upload or replace the profile photo. Multipart, field `photo`: JPG, PNG or WebP, under 2 MB. Returns the user resource. Throttled `avatar` (10 / min per customer) |
| `DELETE` | `/me/avatar` | Remove the profile photo. Returns the user resource. Not an error when there is none |
| `POST` | `/me/deletion/code` | Send a code on WhatsApp to the account's own number. Throttled `auth` |
| `POST` | `/me/deletion` | Delete the account: `{code}`. Ends every session. Throttled `auth`. See [actions.md](actions.md) |
| `GET` | `/addresses` | List the user addresses |
| `POST` | `/addresses` | Create |
| `PATCH` | `/addresses/{id}` | Update - **scoped to the authenticated user** |
| `DELETE` | `/addresses/{id}` | Delete - **scoped to the authenticated user** |
| `POST` | `/addresses/{id}/default` | Set as default |
| `POST` | `/devices` | Register or refresh an FCM token |
| `DELETE` | `/devices/{token}` | Deregister on logout |

## Address fields

Standard order: `full_address` (Address), `area`, `city`, `landmark`, `district`, `state`,
`pincode`. `full_address`, `area` and `pincode` are required.

- `city`, `state` may be omitted; `district` may be omitted but not sent blank. The server
  fills them in from the PIN (`CompleteAddressPlaceAction`). The website form requires all three.
- `house_number` and `street` from older clients are still accepted and joined into
  `full_address`. If both arrive, `full_address` wins.
- Responses carry every field; `district` is null on an old address.

## Security

`/addresses/{id}` is the classic IDOR surface. Every route binding resolves through a
user-scoped Repository method, never `Address::find($id)`.

## Profile photo

`AvatarController` -> `UpdateAvatarRequest` -> `UpdateCustomerAvatarAction` /
`RemoveCustomerAvatarAction` -> `UserRepository::setAvatar`. Both routes act on the token's
owner only - there is no id to point at. The file is stored by `ImageStore` under
`public/uploads/avatars/YYYY/MM/` with a random name; replacing or removing deletes the old
file after the commit, if nothing else uses it. `avatar` is not mass assignable, so
`PATCH /me` cannot set it. The website account sidebar shows the photo, or the initials.

The website does the same from /account/profile: `POST` and `DELETE /account/profile/photo`
(`Web\AvatarController`, same Request and Actions, `throttle:avatar`, session auth). The header
account menu shows the photo too.

## Resources

`UserResource` exposes `id`, `name`, `email`, `phone` (nullable), `avatar_url` (absolute URL,
or null - show the initials), `joined_on` (IST, `dd-mm-yyyy`) and `joined_on_iso`. It never exposes `is_active`: a disabled customer is
refused at sign-in, so an authenticated caller is always active.

The sign-in code never appears in any resource, response or log line.
