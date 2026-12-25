<?php

declare(strict_types=1);

namespace Florex\Payments\Repositories\Admin;

use App\Support\Admin\Concerns\ReadsFilters;
use App\Support\Admin\SimpleTableSource;
use App\Support\Admin\TableQuery;
use App\Support\Database\LikeSearch;
use Florex\Orders\Enums\OrderStatus;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Support\PaymentMethodLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

/**
 * Every payment, for staff - not scoped to a customer; the route's payments.view
 * ability is the gate. The signature and Razorpay's raw answer are never read
 * from the database here, so no screen or export can show them.
 *
 * @extends SimpleTableSource<Payment>
 */
class PaymentAdminRepository extends SimpleTableSource
{
    use ReadsFilters;

    /** The refund filter's values. */
    public const string REFUND_DUE = 'due';

    public const string REFUND_PENDING = 'pending';

    public const string REFUND_FAILED = 'failed';

    public const string REFUND_DONE = 'processed';

    /** @var array<int, string> */
    private const array COLUMNS = [
        'payments.id', 'payments.order_id', 'payments.razorpay_order_id', 'payments.razorpay_payment_id',
        'payments.amount_paise', 'payments.status', 'payments.method', 'payments.verified_at', 'payments.created_at',
    ];

    private const int ROWS_PER_READ = 500;

    public function findWithRefunds(int $paymentId): ?Payment
    {
        return Payment::query()
            ->select(self::COLUMNS)
            ->with(['order.user', 'refunds' => fn ($refunds) => $refunds->with('requestedBy')->orderBy('id')])
            ->find($paymentId);
    }

    /**
     * In batches, not one by one: a cursor would ask for each row's order,
     * customer and refunds again.
     */
    public function cursorForTable(TableQuery $query): LazyCollection
    {
        return $this->forTable($query)->lazy(self::ROWS_PER_READ);
    }

    protected function model(): string
    {
        return Payment::class;
    }

    protected function searchColumns(): array
    {
        return ['razorpay_payment_id', 'razorpay_order_id'];
    }

    protected function extendSearch(Builder $match, string $term): void
    {
        $match->orWhereHas('order', function (Builder $order) use ($term): void {
            $order->where(function (Builder $either) use ($term): void {
                LikeSearch::where($either, 'order_number', $term);
                $either->orWhereHas('user', function (Builder $user) use ($term): void {
                    $user->where(function (Builder $person) use ($term): void {
                        LikeSearch::where($person, 'name', $term);
                        LikeSearch::orWhere($person, 'phone', $term);
                    });
                });
            });
        });
    }

    protected function statusColumn(): ?string
    {
        return null;
    }

    protected function defaultOrder(Builder $builder): void
    {
        $builder->orderByDesc('payments.id');
    }

    protected function applyFilters(Builder $builder, TableQuery $query): void
    {
        $builder->select(self::COLUMNS)
            // As a column, so the list can be sorted by it.
            ->withAggregate('order as order_number', 'order_number')
            ->with(['order.user', 'refunds']);

        $status = PaymentStatus::tryFrom($this->textFilter($query, 'status'));
        if ($status !== null) {
            $builder->where('payments.status', $status);
        }

        $method = $this->textFilter($query, 'method');
        if (array_key_exists($method, PaymentMethodLabel::options())) {
            $builder->where('payments.method', $method);
        }

        $this->filterByRefund($builder, $this->textFilter($query, 'refund'));
        $this->filterBetweenDates($builder, $query, 'payments.created_at');
    }

    private function filterByRefund(Builder $builder, string $refund): void
    {
        match ($refund) {
            self::REFUND_DUE => $this->toBeRefunded($builder),
            self::REFUND_PENDING => $builder->whereHas('refunds', fn (Builder $refunds) => $refunds->where('status', RefundStatus::Pending)),
            self::REFUND_DONE => $builder->whereHas('refunds', fn (Builder $refunds) => $refunds->where('status', RefundStatus::Processed)),
            self::REFUND_FAILED => $builder->whereHas('refunds', fn (Builder $refunds) => $refunds->where('status', RefundStatus::Failed)),
            default => null,
        };
    }

    /**
     * What Orders\Support\PaymentRefundRule allows, in SQL: money received for an
     * order that ended undelivered, with no refund asked for or done.
     */
    private function toBeRefunded(Builder $builder): void
    {
        $builder->whereNotNull('payments.verified_at')
            ->where(fn (Builder $method) => $method
                ->whereNull('payments.method')
                ->orWhere('payments.method', '!=', Payment::METHOD_CASH))
            ->whereHas('order', fn (Builder $order) => $order->whereIn('status', OrderStatus::undeliveredEndStatuses()))
            ->whereDoesntHave('refunds', fn (Builder $refunds) => $refunds->where('status', '!=', RefundStatus::Failed));
    }
}
