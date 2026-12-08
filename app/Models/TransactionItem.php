<?php

namespace App\Models;

use Database\Factories\TransactionItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $transaction_id
 * @property int|null $medicine_id
 * @property string $medicine_sku
 * @property string $medicine_name
 * @property string $medicine_generic_name
 * @property string $medicine_dosage
 * @property string $medicine_category
 * @property string $medicine_unit
 * @property bool $requires_prescription
 * @property float $unit_price
 * @property int $quantity
 * @property float $line_total
 * @property-read Transaction $transaction
 * @property-read Medicine|null $medicine
 */
class TransactionItem extends Model
{
    /** @use HasFactory<TransactionItemFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'medicine_id',
        'medicine_sku',
        'medicine_name',
        'medicine_generic_name',
        'medicine_dosage',
        'medicine_category',
        'medicine_unit',
        'requires_prescription',
        'unit_price',
        'quantity',
        'line_total',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_prescription' => 'boolean',
            'unit_price' => 'float',
            'quantity' => 'integer',
            'line_total' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * @return BelongsTo<Medicine, $this>
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
