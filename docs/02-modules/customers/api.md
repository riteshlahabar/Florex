# Customers - API

All routes require a Sanctum token unless stated. Prefix `/api/v1`.

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/auth/otp/send` | **Public.** Email a one-time code to an address. See [authentication.md](../../03-api/authentication.md) |
| `POST` | `/auth/otp/verify` | **Public.** Exchange a verified code for a Sanctum token |
| `POST` | `/auth/logout` | Revoke the current token |
| `POST` | `/auth/refresh` | Rotate the token |
| `GET` | `/me` | Current user profile |
| `PATCH` | `/me` | Update name and optional contact number. The email address is the identity and is **not** editable |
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

## Resources

`UserResource` exposes `id`, `name`, `email`, `phone` (nullable), `joined_on` (IST,
`dd-mm-yyyy`) and `joined_on_iso`. It never exposes `is_active`: a disabled customer is
refused at sign-in, so an authenticated caller is always active.

The sign-in code never appears in any resource, response or log line.
