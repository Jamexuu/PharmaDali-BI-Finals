<?php

namespace App\Http\Requests\Pos;

use App\Enums\CustomerDiscountType;
use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:medicines,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'discount_type' => ['sometimes', 'string', Rule::in(CustomerDiscountType::values())],
            'payment_method' => ['sometimes', 'string', Rule::in(PaymentMethod::values())],
            'cash_tendered' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ];
    }
}
