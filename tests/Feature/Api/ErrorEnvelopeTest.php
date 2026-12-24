<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Support\Money;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Orders\Exceptions\PriceChangedException;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Support\InteractsWithWhatsAppOtp;

/**
 * The envelope itself.
 *
 * The Flutter client switches on `error.code`, never on the message, so these
 * tests guard the one thing a client cannot work around: a failure that does
 * not arrive in the documented shape.
 */
class ErrorEnvelopeTest extends ApiTestCase
{
    use InteractsWithWhatsAppOtp;

    public function test_an_unknown_endpoint_answers_in_the_error_envelope(): void
    {
        $this->getJson($this->url('does/not/exist'))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND')
            ->assertJsonStructure(['error' => ['code', 'message']]);
    }

    public function test_a_wrong_method_answers_in_the_error_envelope(): void
    {
        $this->postJson($this->url('delivery/dates'))
            ->assertStatus(405)
            ->assertJsonPath('error.code', 'METHOD_NOT_ALLOWED');
    }

    public function test_a_success_carries_a_data_key_and_no_error_key(): void
    {
        $this->getJson($this->url('app/version'))
            ->assertOk()
            ->assertJsonStructure(['data' => ['platforms' => ['android' => ['minimum', 'latest'], 'ios']]])
            ->assertJsonMissingPath('error');
    }

    public function test_a_refused_business_rule_answers_with_its_own_stable_code(): void
    {
        Route::middleware('api')->get('/api/v1/__throws/slot', function (): never {
            throw SlotUnavailableException::full('Morning');
        });

        $this->getJson($this->url('__throws/slot'))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'SLOT_UNAVAILABLE')
            // The failure belongs to one input, so it is also a field error.
            ->assertJsonPath('error.errors.delivery_slot_id.0', 'The Morning slot is fully booked for that date. Please choose another slot.');
    }

    public function test_a_moved_total_is_a_conflict_carrying_both_amounts(): void
    {
        Route::middleware('api')->get('/api/v1/__throws/price', function (): never {
            throw PriceChangedException::between(Money::fromPaise(79500), Money::fromPaise(84500));
        });

        // 409, not 422: the state moved under the caller and the client must
        // show the new total and ask for fresh confirmation.
        $this->getJson($this->url('__throws/price'))
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'PRICE_CHANGED')
            ->assertJsonPath('error.expected_total.paise', 79500)
            ->assertJsonPath('error.actual_total.paise', 84500)
            ->assertJsonPath('error.actual_total.display', '₹845');
    }

    public function test_an_unexpected_failure_does_not_leak_its_message(): void
    {
        config(['app.debug' => false]);

        Route::middleware('api')->get('/api/v1/__throws/boom', function (): never {
            throw new RuntimeException('SQLSTATE[42S02]: Base table or view not found: florex.secrets');
        });

        $this->getJson($this->url('__throws/boom'))
            ->assertStatus(500)
            ->assertJsonPath('error.code', 'SERVER_ERROR')
            ->assertJsonPath('error.message', 'Something went wrong at our end. Please try again.')
            ->assertJsonMissing(['florex.secrets']);
    }

    public function test_the_sign_in_endpoint_is_throttled(): void
    {
        $this->fakeWhatsApp();

        /*
         | A different number each time, on purpose: the per-number cooldown
         | would otherwise refuse the second call with OTP_THROTTLED and this
         | test would never reach the per-IP limiter it is about.
         */
        for ($attempt = 1; $attempt <= 8; $attempt++) {
            $this->postJson($this->url('auth/otp/send'), ['phone' => "900000000{$attempt}"])
                ->assertOk();
        }

        // The limit is 8 a minute by IP; the ninth attempt must be refused.
        $this->postJson($this->url('auth/otp/send'), ['phone' => '9000000009'])
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMITED')
            ->assertHeader('Retry-After');
    }
}
