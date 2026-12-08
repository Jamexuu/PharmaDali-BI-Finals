<?php

namespace App\Http\Requests\Inventory;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Traits\NormalizesRequestInputs;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineBatchRequest extends FormRequest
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
        /** @var MedicineBatch|null $batch */
        $batch = $this->route('batch');

        return [
            'batch_number' => [
                'required',
                'string',
                'max:60',
                Rule::unique('medicine_batches', 'batch_number')
                    ->where('medicine_id', $medicine->id)
                    ->ignore($batch?->id),
            ],
            'quantity' => ['required', 'integer', $batch ? 'min:0' : 'min:1', 'max:1000000'],
            'expiry_date' => ['required', 'date'],
            'received_at' => ['nullable', 'date'],
        ];
    }
}
