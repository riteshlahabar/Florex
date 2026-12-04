# Customers - API

All routes require a Sanctum token unless stated. Prefix `/api/v1`.

| Method | Path | Purpose |
|---|---|---|
| `POST` | `/auth/firebase` | **Public.** Exchange a Firebase ID token for a Sanctum token. See [authentication.md](../../03-api/authentication.md) |
| `POST` | `/auth/logout` | Revoke the current token |
| `POST` | `/auth/refresh` | Rotate the token |
| `GET` | `/me` | Current user profile |
| `PATCH` | `/me` | Update name and optional email |
| `GET` | `/addresses` | List the user addresses |
| `POST` | `/addresses` | Create |
| `PATCH` | `/addresses/{id}` | Update - **scoped to the authenticated user** |
| `DELETE` | `/addresses/{id}` | Delete - **scoped to the authenticated user** |
| `POST` | `/addresses/{id}/default` | Set as default |
| `POST` | `/devices` | Register or refresh an FCM token |
| `DELETE` | `/devices/{token}` | Deregister on logout |

## Security

`/addresses/{id}` is the classic IDOR surface. Every route binding resolves through a
user-scoped Repository method, never `Address::find($id)`.

## Resources

`UserResource` exposes `id`, `name`, `phone`, `email`, `created_at` (IST, `dd-mm-yyyy`).
It never exposes `firebase_uid`.
