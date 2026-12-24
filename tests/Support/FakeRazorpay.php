<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Assert;

/**
 * Razorpay behind Http::fake: opens orders, lists payments and takes refunds,
 * or is down. Nothing ever leaves the machine.
 *
 * It also proves the gateway is never called inside a transaction: every call
 * is checked against the level the test itself started at.
 */
final class FakeRazorpay
{
    public const string KEY_ID = 'rzp_test_fake';

    public const string KEY_SECRET = 'fake-secret';

    public const string WEBHOOK_SECRET = 'fake-webhook-secret';

    public bool $isDown = false;

    /** What the next refund answers with. */
    public string $refundStatus = 'pending';

    /** @var array<int, Request> */
    public array $requests = [];

    /** @var array<string, array<string, mixed>> orders by id */
    public array $orders = [];

    /** @var array<string, array<string, mixed>> payments by id */
    private array $payments = [];

    private int $sequence = 0;

    private function __construct(private readonly int $transactionLevel) {}

    public static function install(): self
    {
        $fake = new self(DB::transactionLevel());

        config([
            'services.razorpay.enabled' => true,
            'services.razorpay.bypass' => false,
            'services.razorpay.key_id' => self::KEY_ID,
            'services.razorpay.key_secret' => self::KEY_SECRET,
            'services.razorpay.webhook_secret' => self::WEBHOOK_SECRET,
        ]);
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => str_starts_with($request->url(), 'https://api.razorpay.com/v1/') ? $fake->answer($request) : null);

        return $fake;
    }

    /**
     * A payment made at Razorpay on one of its orders.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public function pay(string $razorpayOrderId, array $overrides = []): array
    {
        $payment = [
            'id' => 'pay_Fake'.(++$this->sequence),
            'entity' => 'payment',
            'order_id' => $razorpayOrderId,
            'amount' => $this->orders[$razorpayOrderId]['amount'] ?? 0,
            'currency' => 'INR',
            'status' => 'captured',
            'method' => 'upi',
            ...$overrides,
        ];

        return $this->payments[$payment['id']] = $payment;
    }

    public static function signature(string $razorpayOrderId, string $razorpayPaymentId): string
    {
        return hash_hmac('sha256', $razorpayOrderId.'|'.$razorpayPaymentId, self::KEY_SECRET);
    }

    /**
     * @return array<int, string> "POST orders", oldest first
     */
    public function calls(): array
    {
        return array_map(
            fn (Request $request): string => $request->method().' '.strtok(substr($request->url(), strlen('https://api.razorpay.com/v1/')), '?'),
            $this->requests,
        );
    }

    private function answer(Request $request): mixed
    {
        Assert::assertSame($this->transactionLevel, DB::transactionLevel(), 'Razorpay was called inside a transaction.');
        Assert::assertSame('Basic '.base64_encode(self::KEY_ID.':'.self::KEY_SECRET), $request->header('Authorization')[0] ?? null);

        $this->requests[] = $request;

        if ($this->isDown) {
            return Http::failedConnection();
        }

        $path = (string) parse_url($request->url(), PHP_URL_PATH);

        return match (true) {
            $request->method() === 'POST' && $path === '/v1/orders' => $this->createOrder($request->data()),
            $path === '/v1/orders' => Http::response(['items' => array_values(array_filter(
                $this->orders,
                fn (array $order): bool => $order['receipt'] === $request->data()['receipt'],
            ))]),
            preg_match('#^/v1/orders/(\w+)/payments$#', $path, $m) === 1 => Http::response(['items' => array_values(array_filter(
                $this->payments,
                fn (array $payment): bool => $payment['order_id'] === $m[1],
            ))]),
            preg_match('#^/v1/payments/(\w+)/refund$#', $path, $m) === 1 => Http::response([
                'id' => 'rfnd_Fake'.(++$this->sequence),
                'payment_id' => $m[1],
                'amount' => $request->data()['amount'],
                'status' => $this->refundStatus,
            ]),
            preg_match('#^/v1/payments/(\w+)$#', $path, $m) === 1 && isset($this->payments[$m[1]]) => Http::response($this->payments[$m[1]]),
            default => Http::response(['error' => ['code' => 'BAD_REQUEST_ERROR', 'description' => 'The id provided does not exist']], 400),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createOrder(array $data): mixed
    {
        if (in_array($data['receipt'], array_column($this->orders, 'receipt'), true)) {
            return Http::response(['error' => ['code' => 'BAD_REQUEST_ERROR', 'description' => 'Duplicate request.']], 400);
        }

        $order = [
            'id' => 'order_Fake'.(++$this->sequence),
            'amount' => $data['amount'],
            'currency' => $data['currency'],
            'receipt' => $data['receipt'],
            'status' => 'created',
        ];

        return Http::response($this->orders[$order['id']] = $order);
    }
}
