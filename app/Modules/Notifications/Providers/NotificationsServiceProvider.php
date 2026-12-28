<?php

declare(strict_types=1);

namespace Florex\Notifications\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Catalog\Events\ContentReported;
use Florex\Catalog\Events\QuestionAnswered;
use Florex\Catalog\Events\QuestionAsked;
use Florex\Catalog\Events\ReviewSubmitted;
use Florex\Catalog\Events\VariantStockLow;
use Florex\Content\Events\ContactFormSubmitted;
use Florex\Customers\Events\CustomerApprovalChanged;
use Florex\Customers\Events\CustomerRegistered;
use Florex\Delivery\Events\SlotNearCapacity;
use Florex\Notifications\Actions\ReportUnexpectedErrorAction;
use Florex\Notifications\Actions\SendSystemAlertAction;
use Florex\Notifications\Channels\ChannelRegistry;
use Florex\Notifications\Channels\DatabaseChannel;
use Florex\Notifications\Channels\FcmChannel;
use Florex\Notifications\Channels\MailChannel;
use Florex\Notifications\Channels\SmsChannel;
use Florex\Notifications\Channels\WhatsAppChannel;
use Florex\Notifications\Console\CheckSystemHealthCommand;
use Florex\Notifications\Console\DispatchDueNotificationsCommand;
use Florex\Notifications\Contracts\PushSender;
use Florex\Notifications\Contracts\SmsGateway;
use Florex\Notifications\Contracts\WhatsAppLink;
use Florex\Notifications\Contracts\WhatsAppSender;
use Florex\Notifications\Http\Livewire\Admin\CampaignsTable;
use Florex\Notifications\Listeners\MoveDeliveryReminder;
use Florex\Notifications\Listeners\NotifyAdminCancellationRequested;
use Florex\Notifications\Listeners\NotifyAdminContactSubmitted;
use Florex\Notifications\Listeners\NotifyAdminContentReported;
use Florex\Notifications\Listeners\NotifyAdminOrderCancelled;
use Florex\Notifications\Listeners\NotifyAdminOrderPaid;
use Florex\Notifications\Listeners\NotifyAdminQuestionPending;
use Florex\Notifications\Listeners\NotifyAdminReviewPending;
use Florex\Notifications\Listeners\NotifyAdminSlotNearCapacity;
use Florex\Notifications\Listeners\NotifyAdminStockLow;
use Florex\Notifications\Listeners\NotifyCustomerApprovalChanged;
use Florex\Notifications\Listeners\NotifyCustomerRegistered;
use Florex\Notifications\Listeners\NotifyOrderCancelled;
use Florex\Notifications\Listeners\NotifyOrderConfirmed;
use Florex\Notifications\Listeners\NotifyOrderPaid;
use Florex\Notifications\Listeners\NotifyOrderPaymentFailed;
use Florex\Notifications\Listeners\NotifyOrderRejected;
use Florex\Notifications\Listeners\NotifyOrderStatusAdvanced;
use Florex\Notifications\Listeners\NotifyQuestionAnswered;
use Florex\Notifications\Listeners\NotifyRefundRequested;
use Florex\Notifications\Listeners\NotifyRefundSettled;
use Florex\Notifications\Repositories\PushTokenRepository;
use Florex\Notifications\Services\FirebasePushSender;
use Florex\Notifications\Services\LogPushSender;
use Florex\Notifications\Services\LogSmsGateway;
use Florex\Notifications\Services\WhatsAppWebService;
use Florex\Notifications\Support\MonitoringHooks;
use Florex\Orders\Events\OrderCancellationRequested;
use Florex\Orders\Events\OrderCancelled;
use Florex\Orders\Events\OrderConfirmed;
use Florex\Orders\Events\OrderPaid;
use Florex\Orders\Events\OrderPaymentFailed;
use Florex\Orders\Events\OrderRejected;
use Florex\Orders\Events\OrderRescheduled;
use Florex\Orders\Events\OrderStatusAdvanced;
use Florex\Payments\Events\RefundRequested;
use Florex\Payments\Events\RefundSettled;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Kreait\Firebase\Factory;
use Livewire\Livewire;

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
        $this->app->singleton(SendSystemAlertAction::class);
        $this->app->singleton(ReportUnexpectedErrorAction::class);
        $this->app->singleton(MonitoringHooks::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->registerListeners();
        $this->registerSchedule();
        $this->registerMonitoring();

        Livewire::component('admin.campaigns-table', CampaignsTable::class);

        if ($this->app->runningInConsole()) {
            $this->commands([DispatchDueNotificationsCommand::class, CheckSystemHealthCommand::class]);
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
        $this->listen(CustomerRegistered::class, NotifyCustomerRegistered::class);
        $this->listen(CustomerApprovalChanged::class, NotifyCustomerApprovalChanged::class);
        $this->listen(ReviewSubmitted::class, NotifyAdminReviewPending::class);
        $this->listen(ContactFormSubmitted::class, NotifyAdminContactSubmitted::class);
        $this->listen(SlotNearCapacity::class, NotifyAdminSlotNearCapacity::class);
        $this->listen(VariantStockLow::class, NotifyAdminStockLow::class);
        $this->listen(OrderConfirmed::class, NotifyOrderConfirmed::class);
        $this->listen(OrderPaid::class, NotifyOrderPaid::class);
        $this->listen(OrderPaid::class, NotifyAdminOrderPaid::class);
        $this->listen(OrderPaymentFailed::class, NotifyOrderPaymentFailed::class);
        $this->listen(OrderRejected::class, NotifyOrderRejected::class);
        $this->listen(OrderCancelled::class, NotifyOrderCancelled::class);
        $this->listen(OrderCancelled::class, NotifyAdminOrderCancelled::class);
        $this->listen(OrderCancellationRequested::class, NotifyAdminCancellationRequested::class);
        $this->listen(RefundRequested::class, NotifyRefundRequested::class);
        $this->listen(RefundSettled::class, NotifyRefundSettled::class);
        $this->listen(OrderStatusAdvanced::class, NotifyOrderStatusAdvanced::class);
        $this->listen(OrderRescheduled::class, MoveDeliveryReminder::class);
        $this->listen(QuestionAsked::class, NotifyAdminQuestionPending::class);
        $this->listen(QuestionAnswered::class, NotifyQuestionAnswered::class);
        $this->listen(ContentReported::class, NotifyAdminContentReported::class);
    }

    /**
     * A listener that can never break what raised its event: an order, a payment
     * or a webhook has already been saved, so a message that cannot be made is
     * reported to the log and the request goes on.
     *
     * @param  class-string  $event
     * @param  class-string  $listener
     */
    private function listen(string $event, string $listener): void
    {
        Event::listen($event, function (object $payload) use ($listener): void {
            rescue(fn () => $this->app->make($listener)->handle($payload));
        });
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

    private function registerMonitoring(): void
    {
        if (! config('monitoring.enabled')) {
            return;
        }

        $hooks = $this->app->make(MonitoringHooks::class);

        $hooks->register();
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $hooks->schedule($schedule));
    }
}
