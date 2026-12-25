<?php

declare(strict_types=1);

namespace Florex\Notifications\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Catalog\Events\ReviewSubmitted;
use Florex\Catalog\Events\VariantStockLow;
use Florex\Content\Events\ContactFormSubmitted;
use Florex\Customers\Events\CustomerApprovalChanged;
use Florex\Customers\Events\CustomerRegistered;
use Florex\Delivery\Events\SlotNearCapacity;
use Florex\Notifications\Channels\ChannelRegistry;
use Florex\Notifications\Channels\DatabaseChannel;
use Florex\Notifications\Channels\FcmChannel;
use Florex\Notifications\Channels\MailChannel;
use Florex\Notifications\Channels\SmsChannel;
use Florex\Notifications\Channels\WhatsAppChannel;
use Florex\Notifications\Console\DispatchDueNotificationsCommand;
use Florex\Notifications\Contracts\PushSender;
use Florex\Notifications\Contracts\SmsGateway;
use Florex\Notifications\Contracts\WhatsAppLink;
use Florex\Notifications\Contracts\WhatsAppSender;
use Florex\Notifications\Listeners\MoveDeliveryReminder;
use Florex\Notifications\Listeners\NotifyAdminContactSubmitted;
use Florex\Notifications\Listeners\NotifyAdminOrderPaid;
use Florex\Notifications\Listeners\NotifyAdminReviewPending;
use Florex\Notifications\Listeners\NotifyAdminSlotNearCapacity;
use Florex\Notifications\Listeners\NotifyAdminStockLow;
use Florex\Notifications\Listeners\NotifyCustomerApprovalChanged;
use Florex\Notifications\Listeners\NotifyCustomerRegistered;
use Florex\Notifications\Listeners\NotifyOrderCancelled;
use Florex\Notifications\Listeners\NotifyOrderConfirmed;
use Florex\Notifications\Listeners\NotifyOrderRejected;
use Florex\Notifications\Listeners\NotifyOrderStatusAdvanced;
use Florex\Notifications\Repositories\PushTokenRepository;
use Florex\Notifications\Services\FirebasePushSender;
use Florex\Notifications\Services\LogPushSender;
use Florex\Notifications\Services\LogSmsGateway;
use Florex\Notifications\Services\WhatsAppWebService;
use Florex\Orders\Events\OrderCancelled;
use Florex\Orders\Events\OrderConfirmed;
use Florex\Orders\Events\OrderRejected;
use Florex\Orders\Events\OrderRescheduled;
use Florex\Orders\Events\OrderStatusAdvanced;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Kreait\Firebase\Factory;

class NotificationsServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Notifications';

    public function register(): void
    {
        $this->app->singleton(SmsGateway::class, LogSmsGateway::class);
        $this->app->bind(WhatsAppSender::class, WhatsAppWebService::class);
        $this->app->bind(WhatsAppLink::class, WhatsAppWebService::class);
        $this->app->singleton(PushSender::class, fn () => $this->pushSender());
        $this->app->singleton(ChannelRegistry::class, fn () => new ChannelRegistry([
            $this->app->make(DatabaseChannel::class),
            $this->app->make(FcmChannel::class),
            $this->app->make(MailChannel::class),
            $this->app->make(SmsChannel::class),
            $this->app->make(WhatsAppChannel::class),
        ]));
    }

    public function boot(): void
    {
        parent::boot();

        $this->registerListeners();
        $this->registerSchedule();

        if ($this->app->runningInConsole()) {
            $this->commands([DispatchDueNotificationsCommand::class]);
        }
    }

    /**
     * Push is **not** sent when Firebase credentials are absent.
     *
     * Resolving the real sender would throw on a local install and on CI, and a
     * throwing push channel would mark every push log row failed - which looks
     * exactly like a broken FCM project. The log sender makes the gap visible
     * in the log instead, and the rest of the notification path still runs.
     */
    private function pushSender(): PushSender
    {
        $credentials = config('services.firebase.credentials');

        if (! is_string($credentials) || ! is_file($credentials)) {
            return $this->app->make(LogPushSender::class);
        }

        return new FirebasePushSender(
            messaging: (new Factory)->withServiceAccount($credentials)->createMessaging(),
            tokens: $this->app->make(PushTokenRepository::class),
        );
    }

    /**
     * One listener per event, each a single class with one reason to change.
     */
    private function registerListeners(): void
    {
        Event::listen(CustomerRegistered::class, NotifyCustomerRegistered::class);
        Event::listen(CustomerApprovalChanged::class, NotifyCustomerApprovalChanged::class);
        Event::listen(ReviewSubmitted::class, NotifyAdminReviewPending::class);
        Event::listen(ContactFormSubmitted::class, NotifyAdminContactSubmitted::class);
        Event::listen(SlotNearCapacity::class, NotifyAdminSlotNearCapacity::class);
        Event::listen(VariantStockLow::class, NotifyAdminStockLow::class);
        Event::listen(OrderConfirmed::class, NotifyOrderConfirmed::class);
        Event::listen(OrderConfirmed::class, NotifyAdminOrderPaid::class);
        Event::listen(OrderRejected::class, NotifyOrderRejected::class);
        Event::listen(OrderCancelled::class, NotifyOrderCancelled::class);
        Event::listen(OrderStatusAdvanced::class, NotifyOrderStatusAdvanced::class);
        Event::listen(OrderRescheduled::class, MoveDeliveryReminder::class);
    }

    /**
     * The schedule entry lives with the module that owns the job, not in
     * bootstrap/app.php, so Phase 5 stays self-contained.
     *
     * `withoutOverlapping` is not optional: a slow tick overlapping the next
     * one would dispatch the same due rows twice, and the customer would get
     * two reminders.
     */
    private function registerSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(DispatchDueNotificationsCommand::class)
                ->everyFiveMinutes()
                ->withoutOverlapping();
        });
    }
}
