<?php

namespace App\Http\Requests\Inventory;

use App\Enums\MedicineCategory;
use App\Models\Medicine;
use App\Traits\NormalizesRequestInputs;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MedicineRequest extends FormRequest
{
    use NormalizesRequestInputs;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeUppercaseFields(['sku', 'batch_number']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Medicine|null $medicine */
        $medicine = $this->route('medicine');

        return [
            'sku' => [
                'required',
                'string',
                'max:40',
                Rule::unique('medicines', 'sku')->ignore($medicine?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'generic_name' => ['required', 'string', 'max:255'],
            'dosage' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', Rule::enum(MedicineCategory::class)],
            'unit' => ['required', 'string', 'max:30'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'stock' => [$medicine ? 'sometimes' : 'required', 'integer', 'min:0', 'max:1000000'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:1000000'],
            'expiry_date' => ['nullable', 'date'],
            'batch_number' => ['nullable', 'string', 'max:60'],
            'requires_prescription' => ['required', 'boolean'],
        ];
    }
}
