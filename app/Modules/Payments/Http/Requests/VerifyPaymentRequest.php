<?php

declare(strict_types=1);

namespace Florex\Payments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * What Razorpay hands the client after a payment, passed on untouched. The
 * payment id ends up in a Razorpay URL, so its shape is fixed here.
 */
class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'razorpay_order_id' => ['required', 'string', 'max:64', 'regex:/\Aorder_[A-Za-z0-9]+\z/'],
            'razorpay_payment_id' => ['required', 'string', 'max:64', 'regex:/\Apay_[A-Za-z0-9]+\z/'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'razorpay_order_id.*' => 'The Razorpay order id is missing or not valid.',
            'razorpay_payment_id.*' => 'The Razorpay payment id is missing or not valid.',
            'razorpay_signature.*' => 'The Razorpay signature is missing or not valid.',
        ];
    }

    public function razorpayOrderId(): string
    {
        return (string) $this->validated('razorpay_order_id');
    }

    public function razorpayPaymentId(): string
    {
        return (string) $this->validated('razorpay_payment_id');
    }

    public function razorpaySignature(): string
    {
        return (string) $this->validated('razorpay_signature');
    }
}
