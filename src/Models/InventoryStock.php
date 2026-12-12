<?php

namespace Stevebauman\Inventory\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Stevebauman\Inventory\Traits\InventoryStockTrait;

/**
 * Class InventoryStock.
 *
 * @property int|string|null $created_by Set from the auth identifier, which can be a string.
 * @property int|float|numeric-string|null $quantity Null in memory when a stock is created without a quantity.
 * @property int|float|numeric-string $cost Not a column; carried onto the next movement.
 */
class InventoryStock extends BaseModel
{
    use InventoryStockTrait;

    protected $table = 'inventory_stocks';

    protected $fillable = [
        'inventory_id',
        'location_id',
        'quantity',
        'aisle',
        'row',
        'bin',
    ];

    /**
     * The belongsTo inventory item relationship.
     *
     * @return BelongsTo<Inventory, $this>
     */
    public function item()
    {
        return $this->belongsTo(Inventory::class, 'inventory_id', 'id');
    }

    /**
     * The hasMany movements relationship.
     *
     * @return HasMany<InventoryStockMovement, $this>
     */
    public function movements()
    {
        return $this->hasMany(InventoryStockMovement::class, 'stock_id', 'id');
    }

    /**
     * The hasMany transactions relationship.
     *
     * @return HasMany<InventoryTransaction, $this>
     */
    public function transactions()
    {
        return $this->hasMany(InventoryTransaction::class, 'stock_id', 'id');
    }

    /**
     * The hasOne location relationship.
     *
     * @return HasOne<Location, $this>
     */
    public function location()
    {
        return $this->hasOne(Location::class, 'id', 'location_id');
    }
}
