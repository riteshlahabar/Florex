<?php

declare(strict_types=1);

namespace Florex\Notifications\Database\Seeders;

use Florex\Content\Models\NotificationTemplate;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Illuminate\Database\Seeder;

/**
 * The default notification copy, loaded as editable rows.
 *
 * Two things are seeded at once, and the second is easy to miss: **an active
 * row is what enables a channel**. So this seeder is both the default wording
 * and the default channel matrix from
 * docs/02-modules/notifications/actions.md - an admin turning SMS off for an
 * event means deactivating its row, not a code change.
 *
 * `updateOrCreate` is keyed on (event, channel), so re-seeding a live install
 * restores the default wording without duplicating rows. Templates whose event
 * has no copy here are left alone.
 */
class NotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (NotificationTemplateCopy::all() as $eventValue => $copy) {
            $event = NotificationEvent::from($eventValue);

            foreach ($event->defaultChannels() as $channel) {
                NotificationTemplate::query()->updateOrCreate(
                    ['event' => $event->value, 'channel' => $channel->value],
                    [
                        'subject' => $this->subject($copy, $channel),
                        'body' => $copy['body'],
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * For a shop already set up: adds the messages it does not have yet and
     * leaves the ones the admin may have reworded or switched off alone.
     */
    public function addMissing(): void
    {
        foreach (NotificationTemplateCopy::all() as $eventValue => $copy) {
            foreach (NotificationEvent::from($eventValue)->defaultChannels() as $channel) {
                NotificationTemplate::query()->firstOrCreate(
                    ['event' => $eventValue, 'channel' => $channel->value],
                    ['subject' => $this->subject($copy, $channel), 'body' => $copy['body'], 'is_active' => true],
                );
            }
        }
    }

    /**
     * SMS and WhatsApp carry no subject - the body is the whole message, and a 160-
     * character budget has no room for a repeated title.
     *
     * @param  array{subject: string, body: string}  $copy
     */
    private function subject(array $copy, NotificationChannel $channel): ?string
    {
        return in_array($channel, [NotificationChannel::Sms, NotificationChannel::WhatsApp], true) ? null : $copy['subject'];
    }
}
