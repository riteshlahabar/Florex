<?php

declare(strict_types=1);

namespace Florex\Notifications\Enums;

/**
 * WhatsApp is out of scope; adding it later means one more case and one more
 * driver behind the same interface.
 */
enum NotificationChannel: string
{
    case Fcm = 'fcm';
    case Mail = 'mail';
    case Sms = 'sms';
    case Database = 'database';
}
