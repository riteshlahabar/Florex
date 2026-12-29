<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use App\Support\Backup\BackupKind;
use App\Support\Dates;
use DateTimeInterface;
use Florex\Notifications\Data\SystemAlert;
use Florex\Payments\Models\Refund;

/**
 * The wording of every email about the system, with how often each may repeat.
 */
final class SystemAlerts
{
    private const HOURS = 60;

    public static function error(ErrorSummary $error, string $where): SystemAlert
    {
        return new SystemAlert(
            group: 'error.'.$error->group(),
            subject: 'Error on the FLOREX server',
            body: "Something went wrong that the program did not expect.\n\n"
                ."Error: {$error->type}\nIn: {$error->place}\nDuring: {$where}\n\n"
                .'Send this to your developer. The full message is in storage/logs on the server.',
            quietMinutes: 6 * self::HOURS,
            limited: true,
        );
    }

    public static function failedJob(string $job, ErrorSummary $error): SystemAlert
    {
        return new SystemAlert(
            group: 'job.'.md5($job.'|'.$error->group()),
            subject: 'A background job failed',
            body: "A background job failed for the last time and will not run again by itself.\n\n"
                ."Job: {$job}\nError: {$error->type}\nIn: {$error->place}\n\n"
                ."Send this to your developer. Once the cause is fixed, run it again on the server:\n"
                .'php artisan queue:failed, then php artisan queue:retry <id>',
            quietMinutes: 6 * self::HOURS,
            limited: true,
        );
    }

    public static function refundNotSent(Refund $refund): SystemAlert
    {
        return new SystemAlert(
            group: 'refund.'.$refund->id,
            subject: 'Refund not sent: order '.$refund->payment->order->order_number,
            body: "This refund has not reached Razorpay, so the customer has not got the money back.\n\n"
                ."Order: {$refund->payment->order->order_number}\nAmount: {$refund->amount_paise->format()}\n"
                .'Asked for: '.Dates::dateTime($refund->created_at)."\n\n"
                ."Check that the Razorpay keys are right and that the account has enough balance. Then run on the server:\n"
                ."php artisan queue:retry all\n\n"
                .'The same refund is never paid twice. This email comes once a day until the refund is sent.',
            quietMinutes: 24 * self::HOURS,
        );
    }

    public static function backupFailed(BackupKind $kind, string $reason): SystemAlert
    {
        return new SystemAlert(
            group: 'backup.failed.'.$kind->value,
            subject: 'Backup failed: '.strtolower($kind->label()),
            body: "{$kind->label()}: today's backup was not made.\n\nReason: {$reason}\n\n"
                ."Earlier backups are kept. Once it is fixed, run on the server:\nphp artisan florex:backup:run",
            quietMinutes: 6 * self::HOURS,
        );
    }

    public static function backupMissing(BackupKind $kind, ?DateTimeInterface $newest): SystemAlert
    {
        return new SystemAlert(
            group: 'backup.missing.'.$kind->value,
            subject: 'No recent backup: '.strtolower($kind->label()),
            body: "{$kind->label()}: there is no good backup from the last day.\n\n"
                .'Newest good backup: '.(Dates::dateTime($newest) ?? 'none')."\n\n"
                ."Run on the server:\nphp artisan florex:backup:run",
            quietMinutes: 24 * self::HOURS,
        );
    }

    public static function schedulerStopped(?DateTimeInterface $lastSeen): SystemAlert
    {
        return new SystemAlert(
            group: 'scheduler',
            subject: 'The scheduler has stopped',
            body: "The scheduled tasks are not running. Unpaid orders keep their stock, delivery reminders are not sent and there is no backup.\n\n"
                .'Last seen: '.(Dates::dateTime($lastSeen) ?? 'never')."\n\n"
                .'Check the cron job for "php artisan schedule:run" on the server.',
            quietMinutes: 6 * self::HOURS,
        );
    }

    public static function workerStopped(?DateTimeInterface $lastSeen): SystemAlert
    {
        return new SystemAlert(
            group: 'worker',
            subject: 'The queue worker has stopped',
            body: "Background jobs are not running. Messages to customers, refunds and Razorpay updates are waiting. Nothing is lost.\n\n"
                .'Last seen: '.(Dates::dateTime($lastSeen) ?? 'never')."\n\n"
                .'Start "php artisan queue:work" on the server again. The waiting jobs then run by themselves.',
            quietMinutes: 6 * self::HOURS,
        );
    }

    public static function test(): SystemAlert
    {
        return new SystemAlert(
            group: 'test',
            subject: 'FLOREX monitoring test',
            body: 'This is a test. Emails about errors, backups and stopped jobs will reach this address.',
            quietMinutes: 0,
        );
    }

    private function __construct() {}
}
