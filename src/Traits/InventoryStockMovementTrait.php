<?php

namespace Stevebauman\Inventory\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stevebauman\Inventory\Exceptions\StockNotFoundException;

/**
 * Trait InventoryStockMovementTrait.
 */
trait InventoryStockMovementTrait
{
    use DatabaseTransactionTrait;
    use UserIdentificationTrait;

    /**
     * The belongsTo stock relationship.
     *
     * @return BelongsTo
     */
    abstract public function stock();

    /**
     * Overrides the models boot function to set
     * the user ID automatically to every new record.
     *
     * @return void
     */
    public static function bootInventoryStockMovementTrait()
    {
        static::creating(function (self $record) {
            $record->created_by = static::getCurrentUserId();
        });
    }

    /**
     * Rolls back the current movement. If recursive is set to true, it also rolls back
     * every later movement of the stock, and returns one result per movement rolled back,
     * newest first: the stock, or false if that rollback failed.
     *
     * @param  bool  $recursive
     * @return mixed
     *
     * @throws StockNotFoundException
     */
    public function rollback($recursive = false)
    {
        $stock = $this->stock;

        if (is_null($stock)) {
            throw new StockNotFoundException('Movement is not associated with a stock');
        }

        return $stock->rollback($this, $recursive);
    }
}
