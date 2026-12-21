<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stevebauman\Inventory\Interfaces\StateableInterface;
use Stevebauman\Inventory\Traits\InventoryTransactionTrait;

/**
 * Class InventoryTransaction.
 *
 * @property int|string|null $created_by Set from the auth identifier, which can be a string.
 * @property int|float|numeric-string $quantity Decimal columns read back as strings.
 */
class InventoryTransaction extends BaseModel implements StateableInterface
{
    use InventoryTransactionTrait;

    protected $table = 'inventory_transactions';

    protected $fillable = [
        'created_by',
        'stock_id',
        'name',
        'state',
        'quantity',
    ];

    /**
     * The belongsTo stock relationship.
     *
     * @return BelongsTo<InventoryStock, $this>
     */
    public function stock()
    {
        return $this->belongsTo(InventoryStock::class, 'stock_id', 'id');
    }

    /**
     * The hasMany histories relationship.
     *
     * @return HasMany<InventoryTransactionHistory, $this>
     */
    public function histories()
    {
        return $this->hasMany(InventoryTransactionHistory::class, 'transaction_id', 'id');
    }
}
