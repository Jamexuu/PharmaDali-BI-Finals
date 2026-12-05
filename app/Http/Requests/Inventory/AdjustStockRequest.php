<?php

namespace App\Http\Requests\Inventory;

use App\Enums\StockAdjustmentType;
use App\Traits\NormalizesRequestInputs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustStockRequest extends FormRequest
{
    use NormalizesRequestInputs;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeUppercaseFields(['batch_number']);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var \App\Models\Medicine $medicine */
        $medicine = $this->route('medicine');

        return [
            'type' => ['required', 'string', Rule::enum(StockAdjustmentType::class)],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'batch_id' => ['nullable', 'integer'],
            'batch_number' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('medicine_batches', 'batch_number')->where('medicine_id', $medicine->id),
            ],
            'expiry_date' => ['nullable', 'date', 'required_with:batch_number'],
        ];
    }
}
