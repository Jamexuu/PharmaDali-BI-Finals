<?php

namespace App\Models;

use App\Enums\MedicineCategory;
use Database\Factories\MedicineFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property string $generic_name
 * @property string $dosage
 * @property MedicineCategory $category
 * @property string $unit
 * @property float $price
 * @property int $stock
 * @property int $reorder_level
 * @property Carbon|null $expiry_date
 * @property bool $requires_prescription
 * @property-read Collection<int, MedicineBatch> $batches
 */
class Medicine extends Model
{
    /** @use HasFactory<MedicineFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sku',
        'name',
        'generic_name',
        'dosage',
        'category',
        'unit',
        'price',
        'stock',
        'reorder_level',
        'expiry_date',
        'requires_prescription',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => MedicineCategory::class,
            'price' => 'float',
            'stock' => 'integer',
            'reorder_level' => 'integer',
            'expiry_date' => 'date:Y-m-d',
            'requires_prescription' => 'boolean',
        ];
    }

    /**
     * @return HasMany<MedicineBatch, $this>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class)
            ->orderBy('expiry_date')
            ->orderBy('id');
    }

    /**
     * @return HasMany<TransactionItem, $this>
     */
    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }
}
