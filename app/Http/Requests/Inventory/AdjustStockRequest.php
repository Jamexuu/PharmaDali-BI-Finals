<?php

namespace App\Http\Requests\Inventory;

use App\Enums\StockAdjustmentType;
use App\Models\Medicine;
use App\Traits\NormalizesRequestInputs;
use Illuminate\Contracts\Validation\ValidationRule;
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Medicine $medicine */
        $medicine = $this->route('medicine');
        $isStockIn = $this->input('type') === StockAdjustmentType::In->value;

        return [
            'type' => ['required', 'string', Rule::enum(StockAdjustmentType::class)],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'batch_id' => [
                'nullable',
                'integer',
                Rule::exists('medicine_batches', 'id')->where('medicine_id', $medicine->id),
            ],
            'batch_number' => [
                'nullable',
                'string',
                'max:60',
                Rule::when(
                    $isStockIn,
                    [Rule::unique('medicine_batches', 'batch_number')->where('medicine_id', $medicine->id)],
                ),
            ],
            'expiry_date' => [
                'nullable',
                'date',
                Rule::when($isStockIn, ['required_with:batch_number']),
            ],
        ];
    }
}
