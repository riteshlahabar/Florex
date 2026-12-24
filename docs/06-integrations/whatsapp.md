# WhatsApp

Sign-in codes and order updates go out on WhatsApp through FLOREX's own copy of the
`whatsapp_web` service (Node, Baileys; `github.com/riteshlahabar/whatsapp_web`). FLOREX
talks to it over HTTP; the service holds the WhatsApp session.

## Setting it up

1. Run a copy of the service for FLOREX: own port, `SESSION_NAME`, API key and subdomain.
2. Admin > Content > Settings > **WhatsApp**: save the **Service address** and **API key**.
3. The same page shows the QR code. On the phone: WhatsApp > Linked devices > Link a device,
   and scan it. The page turns to "Connected" by itself.

Until step 3 is done nobody can sign in with a real code. On `local`, `development` and
`staging`, `AUTH_TEST_SIGN_IN_CODE=123456` signs in with nothing sent; production ignores it.

## Settings (group `whatsapp`)

| Key | Notes |
|---|---|
| `whatsapp.service_url` | full `http(s)` address, no trailing slash needed |
| `whatsapp.api_key` | `password` setting: encrypted, never shown again, sent as `x-api-key` |

## Code (`Florex\Notifications`)

| Class | Job |
|---|---|
| `Contracts\WhatsAppSender` | send one text; throws `WhatsAppFailedException` |
| `Contracts\WhatsAppLink` | connection status with QR, disconnect |
| `Services\WhatsAppWebService` | both, over `GET /status`, `GET /qr`, `POST /send`, `POST /logout` |
| `Channels\WhatsAppChannel` | order notifications, channel `whatsapp` |
| `Http\Controllers\Admin\WhatsAppController` | the card's status JSON and the Disconnect button (`settings.manage`) |

`SendPhoneOtpAction` sends the code at once. Order updates are queued like every other
channel, and one with no phone number or a service that is down is logged as failed
without stopping the email or the push.
