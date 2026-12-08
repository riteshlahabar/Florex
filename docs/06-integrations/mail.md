# Mail Integration

Email now carries the **sign-in code**, not just order updates - so a wrong SMTP password
locks every customer out. That is why the credentials are admin-editable with a test
button, and why the code is sent synchronously.

## Where the credentials live

The `mail` settings group, edited at **Settings > Mail** in the admin panel and stored in
the `settings` table (D18). `.env` is the fallback for any key left blank.

| Key | Type | Notes |
|---|---|---|
| `mail.mailer` | select | `smtp` or `log`. Seeded `log` |
| `mail.host` | string | |
| `mail.port` | integer | 1-65535, cast to int before the transport is built |
| `mail.encryption` | select | `tls`, `ssl`, `none` - mapped to a Symfony scheme, see below |
| `mail.username` | string | |
| `mail.password` | **password** | encrypted at rest, masked everywhere, never rendered back |
| `mail.from_address` | string | validated as an address |
| `mail.from_name` | string | Seeded `FLOREX` |

Seeded **empty on `log`** by `MailSettingsSeeder`: a fresh install sends nothing anywhere.
A placeholder SMTP host would mean sign-in codes failing against a server nobody owns,
which looks exactly like a broken login.

## How the settings reach the mailer

`App\Support\Mail\RuntimeMailConfig::apply()` pushes the saved values into `config('mail.*')`
and then calls `forgetMailers()`, because the manager memoises a built mailer and that
instance holds the transport it was built with. It is called at the point of sending -
`MailChannel`, `SendEmailOtpAction`, `SendTestMailAction` - rather than from a
ServiceProvider's boot: almost no request sends email, and on a long-lived queue worker a
boot-time override would keep the credentials the worker started with.

`mail.encryption` is an admin-facing word. Symfony chooses a transport by **scheme**, so
`ssl` becomes `smtps` (implicit TLS, usually 465) and `tls`/`none` become `smtp` (which
upgrades with STARTTLS when the server offers it, usually 587).

A blank setting is never written to the config, so a half-filled form cannot leave the
shop with no mailer at all.

## The test email

**Settings > Mail > Send a test email** calls `SendTestMailAction` with the signed-in
admin's own address. The transport's own error is shown verbatim on failure -
"Connection refused" and "535 authentication failed" tell an admin which field is wrong,
and a tidy "could not send" does not. Save first, then send.

## The password

- Encrypted with the application key (`SettingSecret`), so a database dump does not hand
  over the mailbox
- Masked in the settings table, the detail row and every export
- Blank on save means "keep the stored one", because the form never renders it back
- Refused by the settings **import** outright: the export masks it, so a round-trip would
  otherwise overwrite the real password with the mask
- An unchanged password is compared as plaintext, since encryption is randomised and
  comparing ciphertext would report a change on every save

## Sending the sign-in code

Synchronous, not queued - a customer is waiting on the verify screen, and a queue with no
worker running is the normal state of a shared host. Order notifications stay queued.

Subject and body are the `otp.email_subject` and `otp.email_body` settings, with `{code}`
and `{minutes}` substituted. There is no Blade view: the copy is a database row, and a
view would be a second place the same words could live.

## Local development

`MAIL_MAILER=log` plus the seeded `mail.mailer = log` writes the whole email - code
included - to `storage/logs/laravel.log`. The entire sign-in flow can be walked through
with no SMTP server and no real inbox.

## Order and alert email

The `Notifications` module owns templates, channels and the delivery log; `MailChannel`
sends on this same transport. An admin alert recipient list that is empty sends nothing
rather than failing, but a recipient with no address is logged as a failure - the log is
the audit trail for whether anyone was actually told.
