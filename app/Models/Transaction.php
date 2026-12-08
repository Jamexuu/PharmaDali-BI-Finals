<?php

namespace App\Models;

use App\Enums\CustomerDiscountType;
use App\Enums\PaymentMethod;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $reference_no
 * @property int|null $user_id
 * @property string $cashier_name
 * @property string $cashier_admin_id
 * @property CustomerDiscountType $discount_type
 * @property PaymentMethod $payment_method
 * @property int $items_count
 * @property float $subtotal
 * @property float $vatable_sales
 * @property float $vat_amount
 * @property float $discount_amount
 * @property float $total_amount
 * @property float $cash_tendered
 * @property float $change_amount
 * @property Carbon $transacted_at
 * @property-read User|null $user
 * @property-read Collection<int, TransactionItem> $items
 */
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reference_no',
        'user_id',
        'cashier_name',
        'cashier_admin_id',
        'discount_type',
        'payment_method',
        'items_count',
        'subtotal',
        'vatable_sales',
        'vat_amount',
        'discount_amount',
        'total_amount',
        'cash_tendered',
        'change_amount',
        'transacted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_type' => CustomerDiscountType::class,
            'payment_method' => PaymentMethod::class,
            'items_count' => 'integer',
            'subtotal' => 'float',
            'vatable_sales' => 'float',
            'vat_amount' => 'float',
            'discount_amount' => 'float',
            'total_amount' => 'float',
            'cash_tendered' => 'float',
            'change_amount' => 'float',
            'transacted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<TransactionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class)->orderBy('id');
    }
}
