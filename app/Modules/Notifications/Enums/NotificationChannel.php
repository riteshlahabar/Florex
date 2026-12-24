<?php

declare(strict_types=1);

namespace Florex\Notifications\Enums;

enum NotificationChannel: string
{
    case Fcm = 'fcm';
    case Mail = 'mail';
    case Sms = 'sms';
    case WhatsApp = 'whatsapp';
    case Database = 'database';
}
